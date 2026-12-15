<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

class PaymentController extends Controller
{
    public function showTransaction(Request $request, Transaction $transaction)
    {
        $member = $request->user()?->member;
        abort_unless($member && (int) $transaction->member_id === (int) $member->id, 403);
        abort_unless(in_array($transaction->payment_status, ['pending', 'failed'], true), 409, 'Transaksi ini tidak lagi dapat dibayar.');
        abort_unless($transaction->bookings()
            ->whereNotIn('booking_status', ['cancelled', 'completed'])
            ->where(function ($query) {
                $query->whereNull('expired_at')->orWhere('expired_at', '>', now());
            })
            ->exists(), 409, 'Masa pembayaran booking telah berakhir.');

        $transaction->load(['bookings.court', 'bookings.timeSlot', 'member.user']);
        abort_if($transaction->bookings->isEmpty(), 404, 'Tidak ada booking pada transaksi ini.');

        $this->configureMidtrans();

        $customer = $transaction->member?->user;
        $params = [
            'transaction_details' => [
                'order_id' => 'TRX-'.$transaction->id.'-'.now()->timestamp,
                'gross_amount' => (int) $transaction->total_amount,
            ],
            'customer_details' => [
                'first_name' => $customer?->name ?: $transaction->member?->name ?: 'Member',
                'email' => $customer?->email ?: $transaction->member?->email ?: 'member@example.com',
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
        } catch (\Throwable $exception) {
            Log::error('Gagal membuat token pembayaran Midtrans.', [
                'transaction_id' => $transaction->id,
                'message' => $exception->getMessage(),
            ]);

            abort(502, 'Layanan pembayaran belum dapat dihubungi. Periksa konfigurasi Midtrans.');
        }

        return view('payment', compact('transaction', 'snapToken'));
    }

    public function showBooking(Request $request, Booking $booking)
    {
        $member = $request->user()?->member;
        abort_unless($member && (int) $booking->member_id === (int) $member->id, 403);
        abort_unless($booking->payment_status === 'pending', 409, 'Booking ini tidak lagi menunggu pembayaran.');

        $booking->load(['member.user']);
        $this->configureMidtrans();

        $params = [
            'transaction_details' => [
                'order_id' => 'BOOK-'.$booking->id.'-'.now()->timestamp,
                'gross_amount' => (int) $booking->total_price,
            ],
            'customer_details' => [
                'first_name' => $booking->member?->user?->name ?: $booking->member?->name ?: 'Member',
                'email' => $booking->member?->user?->email ?: $booking->member?->email ?: 'member@example.com',
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
        } catch (\Throwable $exception) {
            Log::error('Gagal membuat token pembayaran booking Midtrans.', [
                'booking_id' => $booking->id,
                'message' => $exception->getMessage(),
            ]);

            abort(502, 'Layanan pembayaran belum dapat dihubungi. Periksa konfigurasi Midtrans.');
        }

        return view('payment', compact('booking', 'snapToken'));
    }

    public function callback(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'numeric', 'min:0'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'fraud_status' => ['nullable', 'string'],
        ]);

        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            Log::error('Midtrans callback ditolak karena server key belum dikonfigurasi.');
            return response()->json(['message' => 'Payment gateway is not configured.'], 503);
        }

        $signaturePayload = $validated['order_id']
            .$validated['status_code']
            .$validated['gross_amount']
            .$serverKey;
        $expectedSignature = hash('sha512', $signaturePayload);

        if (! hash_equals($expectedSignature, $validated['signature_key'])) {
            Log::warning('Midtrans callback ditolak: signature tidak valid.', [
                'order_id' => $validated['order_id'],
            ]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        if (! preg_match('/^(TRX|BOOK)-(\d+)-(\d+)$/', $validated['order_id'], $matches)) {
            return response()->json(['message' => 'Invalid order ID.'], 422);
        }

        [$fullOrderId, $orderType, $recordId] = $matches;
        $reportedAmount = (int) round((float) $validated['gross_amount']);
        $externalTransactionId = $validated['transaction_id'] ?? null;
        $status = $validated['transaction_status'];
        $isPaid = in_array($status, ['settlement', 'capture'], true)
            && ($status !== 'capture' || ($validated['fraud_status'] ?? null) === 'accept');

        DB::transaction(function () use (
            $orderType,
            $recordId,
            $reportedAmount,
            $externalTransactionId,
            $status,
            $isPaid,
        ): void {
            if ($orderType === 'TRX') {
                $transaction = Transaction::query()->lockForUpdate()->findOrFail($recordId);
                abort_unless((int) $transaction->total_amount === $reportedAmount, 422, 'Nominal transaksi tidak sesuai.');

                $transaction->midtrans_transaction_id = $externalTransactionId;
                $transactionStatus = $this->transactionPaymentStatus($status, $isPaid);
                if ($transactionStatus !== null) {
                    $transaction->payment_status = $transactionStatus;
                }
                $transaction->save();

                foreach ($transaction->bookings()->lockForUpdate()->get() as $booking) {
                    $booking->midtrans_transaction_id = $externalTransactionId;

                    if (in_array($booking->booking_status, ['cancelled', 'completed', 'no_show'], true)) {
                        $booking->save();
                        continue;
                    }

                    if ($isPaid) {
                        $booking->payment_status = 'paid';
                        $booking->booking_status = 'confirmed';
                        $booking->paid_at = now();
                    } elseif ($status === 'expire') {
                        $booking->payment_status = 'expired';
                        $booking->booking_status = 'cancelled';
                    } elseif (in_array($status, ['cancel', 'deny', 'failure'], true)) {
                        $booking->payment_status = 'failed';
                        if ($status === 'cancel') {
                            $booking->booking_status = 'cancelled';
                        }
                    }

                    $booking->save();
                }

                return;
            }

            $booking = Booking::query()->lockForUpdate()->findOrFail($recordId);
            abort_unless((int) round((float) $booking->total_price) === $reportedAmount, 422, 'Nominal booking tidak sesuai.');

            $booking->midtrans_transaction_id = $externalTransactionId;
            if (in_array($booking->booking_status, ['cancelled', 'completed', 'no_show'], true)) {
                $booking->save();
                Log::warning('Notifikasi Midtrans diterima untuk booking yang sudah tidak aktif.', [
                    'booking_id' => $booking->id,
                    'order_id' => $validated['order_id'] ?? null,
                ]);
                return;
            }

            if ($isPaid) {
                $booking->payment_status = 'paid';
                $booking->booking_status = 'confirmed';
                $booking->paid_at = now();
            } elseif ($status === 'expire') {
                $booking->payment_status = 'expired';
                $booking->booking_status = 'cancelled';
            } elseif (in_array($status, ['cancel', 'deny', 'failure'], true)) {
                $booking->payment_status = 'failed';
                if ($status === 'cancel') {
                    $booking->booking_status = 'cancelled';
                }
            }
            $booking->save();
        });

        Log::info('Midtrans callback processed.', [
            'order_id' => $validated['order_id'],
            'transaction_status' => $status,
        ]);

        return response()->json(['message' => 'Callback processed.']);
    }

    private function configureMidtrans(): void
    {
        if (! filled(config('midtrans.server_key')) || ! filled(config('midtrans.client_key'))) {
            abort(503, 'Midtrans belum dikonfigurasi. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY.');
        }

        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = (bool) config('midtrans.is_sanitized');
        Config::$is3ds = (bool) config('midtrans.is_3ds');
    }

    private function transactionPaymentStatus(string $status, bool $isPaid): ?string
    {
        if ($isPaid) {
            return 'paid';
        }

        return match ($status) {
            'expire' => 'expired',
            'cancel' => 'cancelled',
            'deny', 'failure' => 'failed',
            default => null,
        };
    }
}
