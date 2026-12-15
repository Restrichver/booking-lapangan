<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use App\Models\Transaction;

class AutoCancelBooking extends Command
{
    protected $signature = 'booking:auto-cancel';
    protected $description = 'Auto cancel booking yang sudah expired';

    public function handle()
    {
        $expiredBookings = Booking::where('payment_status', 'pending')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', now())
            ->get();

        $transactionIds = $expiredBookings->pluck('transaction_id')->filter()->unique();

        foreach ($expiredBookings as $booking) {
            $booking->update([
                'booking_status' => 'cancelled',
                'payment_status' => 'expired',
                'cancelled_at' => now(),
                'cancellation_reason' => 'Auto expired (tidak dibayar)',
            ]);
        }

        if ($transactionIds->isNotEmpty()) {
            Transaction::query()
                ->whereIn('id', $transactionIds)
                ->where('payment_status', 'pending')
                ->whereDoesntHave('bookings', function ($query) {
                    $query->whereNotIn('booking_status', ['cancelled', 'completed', 'no_show']);
                })
                ->update(['payment_status' => 'expired']);
        }

        $this->info('Auto cancel booking berhasil dijalankan!');
    }
}