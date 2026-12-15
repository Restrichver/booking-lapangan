<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $user->member && $user->member->id === $booking->member_id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if (!$user->member || $user->member->id !== $booking->member_id) {
            return false;
        }

        if (in_array($booking->booking_status, ['cancelled', 'completed', 'no_show'])) {
            return false;
        }

        // Unpaid reservations are tied to a transaction amount and should
        // expire automatically rather than be individually cancelled.
        if ($booking->payment_status !== 'paid') {
            return false;
        }

        if ($booking->booking_date <= now()->toDateString()) {
            return false;
        }

        return true;
    }
}