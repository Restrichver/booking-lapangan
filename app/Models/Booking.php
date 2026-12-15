<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_code',
        'court_id',
        'member_id',
        'time_slot_id',
        'booking_date',
        'base_price',
        'additional_charges',
        'discount',
        'total_price',
        'payment_status',
        'booking_status',
        'payment_method',
        'transaction_id',
        'midtrans_transaction_id',
        'paid_at',
        'notes',
        'cancellation_reason',
        'cancelled_at',
        'expired_at',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'base_price' => 'decimal:2',
        'additional_charges' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_price' => 'decimal:2',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'expired_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($booking) {
            if (empty($booking->booking_code)) {
                $booking->booking_code = self::generateBookingCode();
            }
        });
    }

    public static function generateBookingCode(): string
    {
        $prefix = 'BK';
        $date = now()->format('Ymd');
        $random = strtoupper(Str::random(4));

        return "{$prefix}-{$date}-{$random}";
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function calculateTotalPrice(): float
    {
        $basePrice = $this->base_price;
        $additionalCharges = $this->additional_charges ?? 0;
        $discount = $this->discount ?? 0;

        return $basePrice + $additionalCharges - $discount;
    }

    public function markAsPaid($paymentMethod, $midtransTransactionId = null): void
    {
        $this->update([
            'payment_status' => 'paid',
            'payment_method' => $paymentMethod,
            'midtrans_transaction_id' => $midtransTransactionId,
            'paid_at' => now(),
            'booking_status' => 'confirmed',
        ]);

        $this->member->updateStatistics();
    }

    public function cancel($reason = null): void
    {
        $this->update([
            'booking_status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
        ]);
    }

    public function complete(): void
    {
        $this->update([
            'booking_status' => 'completed',
        ]);

        $this->member->updateStatistics();
    }

    public function isPending(): bool
    {
        return $this->payment_status === 'pending';
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isConfirmed(): bool
    {
        return $this->booking_status === 'confirmed';
    }

    public function isCancelled(): bool
    {
        return $this->booking_status === 'cancelled';
    }

    public function scopePending($query)
    {
        return $query->where('payment_status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('booking_status', 'confirmed');
    }

    public function scopeForDate($query, $date)
    {
        return $query->where('booking_date', $date);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('booking_date', '>=', now()->toDateString())
                     ->whereNotIn('booking_status', ['cancelled', 'completed']);
    }
}
