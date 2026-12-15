<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user, 401);

        $member = $user->member;
        abort_unless($member, 403, 'Member data not found. Hubungi administrator jika masalah berlanjut.');

        // 🔥 BOOKING MENDATANG (BELUM EXPIRED)
        $upcomingBookings = Booking::where('member_id', $member->id)
            ->where('booking_date', '>=', now()->toDateString())
            ->whereIn('booking_status', ['confirmed', 'pending'])
            ->where(function ($q) {
                $q->where('booking_status', 'confirmed')
                ->orWhere(function ($q2) {
                    $q2->where('booking_status', 'pending')
                        ->where(function ($q3) {
                            $q3->whereNull('expired_at')
                                ->orWhere('expired_at', '>', now());
                        });
                });
            })
            ->with(['court', 'timeSlot'])
            ->orderBy('booking_date')
            ->orderBy('time_slot_id')
            ->get();

        $recentBookings = Booking::where('member_id', $member->id)
            ->where(function ($q) {
                // 🔥 TAMBAHIN YANG SUDAH LUNAS
                $q->where('payment_status', 'paid')

                    // 🔥 yang selesai
                    ->orWhere('booking_status', 'completed')

                    // 🔥 yang dibatalkan
                    ->orWhere('booking_status', 'cancelled')

                    // 🔥 yang expired
                    ->orWhere(function ($q2) {
                        $q2->where('booking_status', 'pending')
                            ->whereNotNull('expired_at')
                            ->where('expired_at', '<=', now());
                    });
            })
            ->with(['court', 'timeSlot'])
            ->latest()
            ->take(10)
            ->get();

        // 🔥 STATS
        $stats = [
            'total_bookings' => Booking::where('member_id', $member->id)
                ->where('payment_status', 'paid')
                ->count(),

            'total_spent' => Booking::where('member_id', $member->id)
                ->where('payment_status', 'paid')
                ->sum('total_price'),

            'membership_type' => $member->membership_type,
            'discount_percentage' => $member->discount_percentage,
        ];

        $transactions = Transaction::where('member_id', $member->id)
            ->whereIn('payment_status', ['pending', 'failed'])
            ->whereHas('bookings', function($q) {
                $q->whereIn('payment_status', ['pending', 'failed'])
                    ->where(function($q2) {
                    $q2->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
                })->where('booking_status', '!=', 'cancelled');
            })
            ->with(['bookings.court', 'bookings.timeSlot'])
            ->latest()
            ->get();

        return view('member.dashboard', compact(
            'member',
            'upcomingBookings',
            'recentBookings',
            'transactions', 
            'stats'
        ));
    }
}
