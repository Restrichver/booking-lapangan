<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'address',
        'date_of_birth',
        'gender',
        'profile_photo',
        'membership_type',
        'membership_expired_at',
        'total_spent',
        'total_bookings',
        'is_active',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'membership_expired_at' => 'date',
        'total_spent' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function completedBookings(): HasMany
    {
        return $this->hasMany(Booking::class)->where('booking_status', 'completed');
    }

    public function getDiscountPercentageAttribute(): int
    {
        if (! $this->isMembershipActive()) {
            return 0;
        }

        return match ($this->membership_type) {
            'platinum' => 20,
            'gold' => 15,
            'silver' => 10,
            default => 0,
        };
    }

    public function isMembershipActive(): bool
    {
        if (! $this->membership_expired_at) {
            return $this->membership_type === 'regular';
        }

        return $this->membership_expired_at->copy()->endOfDay()->isFuture();
    }

    public function updateStatistics(): void
    {
        $this->total_bookings = $this->completedBookings()->count();
        $this->total_spent = $this->completedBookings()->sum('total_price');
        $this->save();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByMembershipType($query, $type)
    {
        return $query->where('membership_type', $type);
    }
}