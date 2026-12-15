<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\TimeSlot;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user()->member;

        $bookings = Booking::where('member_id', $member->id)
            ->where('booking_date', '>=', now()->toDateString())
            ->whereNotIn('booking_status', ['cancelled', 'completed'])
            ->with(['court', 'timeSlot'])
            ->orderBy('booking_date')
            ->paginate(10);

        return view('member.booking.index', compact('bookings'));
    }

    public function create(Request $request): View
    {
        $selectedDate = $request->get('date', now()->toDateString());

        $courts = Court::where('is_available', true)
            ->with('courtType')
            ->get();

        $timeSlots = TimeSlot::where('is_active', true)
            ->orderBy('start_time')
            ->get();

        // 🔥 ================= LOGIC WARNA TANGGAL =================
        $dateStatus = [];

        $dates = Booking::select('booking_date', 'court_id')
            ->whereNotIn('booking_status', ['cancelled', 'no_show'])
            ->where(function ($query) {
                $query->where('booking_status', '!=', 'pending')
                    ->orWhereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->get()
            ->groupBy(function ($item) {
                return \Carbon\Carbon::parse($item->booking_date)->format('Y-m-d');
            });

        $totalSlots = TimeSlot::where('is_active', true)->count();
        $totalCourts = Court::where('is_available', true)->count();

        foreach ($dates as $date => $bookings) {

            $courtGroups = $bookings->groupBy('court_id');

            $fullCourts = 0;

            foreach ($courtGroups as $courtId => $courtBookings) {
                if ($courtBookings->count() >= $totalSlots) {
                    $fullCourts++;
                }
            }

            if ($fullCourts >= $totalCourts) {
                $dateStatus[$date] = 'full'; // 🔴
            } elseif ($fullCourts > 0) {
                $dateStatus[$date] = 'almost'; // 🟠
            } else {
                $dateStatus[$date] = 'available'; // 🟢
            }
        }

        $dateStatus = collect($dateStatus);

        return view('member.booking.create', compact(
            'courts',
            'timeSlots',
            'selectedDate',
            'dateStatus'
        ));
    }

    public function store(Request $request)
    {
        if (! $request->has('slots')) {
            return response()->json(['error' => 'Pilih minimal satu slot booking.'], 422);
        }

        $validated = $request->validate([
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*' => ['required', 'integer', 'distinct', 'exists:time_slots,id'],
        ]);

        $member = $request->user()->member;
        abort_unless($member, 403, 'Akun belum memiliki data member.');

        $court = Court::query()->where('is_available', true)->findOrFail($validated['court_id']);

        try {
            $transaction = DB::transaction(function () use ($validated, $member, $court) {
                // Serialize booking attempts for this court to reduce the chance
                // of two requests claiming the same time slot concurrently.
                $lockedCourt = Court::query()->lockForUpdate()->findOrFail($court->id);
                $totalAmount = 0;
                $bookingRows = [];

                foreach ($validated['slots'] as $slotId) {
                    $timeSlot = TimeSlot::query()->findOrFail($slotId);

                    if (! $timeSlot->is_active) {
                        throw ValidationException::withMessages([
                            'slots' => 'Slot waktu yang dipilih sedang tidak aktif.',
                        ]);
                    }

                    $alreadyBooked = Booking::query()
                        ->where('court_id', $lockedCourt->id)
                        ->where('time_slot_id', $slotId)
                        ->where('booking_date', $validated['date'])
                        ->whereNotIn('booking_status', ['cancelled', 'no_show'])
                        ->where(function ($query) {
                            $query->where('booking_status', '!=', 'pending')
                                ->orWhereNull('expired_at')
                                ->orWhere('expired_at', '>', now());
                        })
                        ->exists();

                    if ($alreadyBooked) {
                        throw ValidationException::withMessages([
                            'slots' => 'Slot sudah dibooking. Silakan pilih slot lain.',
                        ]);
                    }

                    $basePrice = $lockedCourt->getPriceForDate($validated['date']);
                    if ($timeSlot->is_prime_time) {
                        $basePrice += (float) $timeSlot->prime_time_surcharge;
                    }

                    $discount = ($basePrice * $member->discount_percentage) / 100;
                    $totalPrice = $basePrice - $discount;
                    $totalAmount += $totalPrice;

                    $bookingRows[] = [
                        'member_id' => $member->id,
                        'court_id' => $lockedCourt->id,
                        'time_slot_id' => $timeSlot->id,
                        'booking_date' => $validated['date'],
                        'base_price' => $basePrice,
                        'discount' => $discount,
                        'total_price' => $totalPrice,
                    ];
                }

                $transaction = Transaction::query()->create([
                    'member_id' => $member->id,
                    'transaction_code' => 'TRX-'.strtoupper(Str::random(6)),
                    'total_amount' => (int) round($totalAmount),
                    'payment_status' => 'pending',
                ]);

                foreach ($bookingRows as $bookingData) {
                    Booking::query()->create([
                        ...$bookingData,
                        'transaction_id' => $transaction->id,
                        'booking_code' => 'BOOK-'.strtoupper(Str::random(6)),
                        'payment_status' => 'pending',
                        'booking_status' => 'pending',
                        'expired_at' => now()->addMinutes(10),
                    ]);
                }

                return $transaction;
            });

            return response()->json([
                'success' => true,
                'transaction_id' => $transaction->id,
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => $exception->errors(),
            ], 422);
        } catch (\Throwable $exception) {
            Log::error('Gagal membuat booking.', [
                'user_id' => $request->user()?->id,
                'court_id' => $validated['court_id'] ?? null,
                'date' => $validated['date'] ?? null,
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'error' => 'Booking belum dapat diproses. Silakan coba lagi.',
            ], 500);
        }
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load(['court.courtType', 'timeSlot', 'member']);

        return view('member.booking.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $booking->cancel($request->reason);

        return redirect()->route('member.booking.history')
            ->with('success', 'Booking berhasil dibatalkan.');
    }

    public function history(Request $request): View
    {
        $member = $request->user()->member;

        $bookings = Booking::where('member_id', $member->id)
            ->with(['court', 'timeSlot', 'member.user']) 
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('member.booking.history', compact('bookings'));
    }
}
