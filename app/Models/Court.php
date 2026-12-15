<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Court extends Model
{
    use HasFactory;

    protected $fillable = [
        'court_type_id',
        'name',
        'description',
        'image',
        'price_per_hour',
        'weekend_price_per_hour',
        'capacity',
        'facilities',
        'is_available',
    ];

    protected $casts = [
        'price_per_hour' => 'decimal:2',
        'weekend_price_per_hour' => 'decimal:2',
        'facilities' => 'array',
        'is_available' => 'boolean',
    ];

    public function courtType(): BelongsTo
    {
        return $this->belongsTo(CourtType::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getPriceForDate($date): float
    {
        $dayOfWeek = Carbon::parse($date)->dayOfWeek;
        $isWeekend = in_array($dayOfWeek, [0, 6]);

        if ($isWeekend && $this->weekend_price_per_hour) {
            return $this->weekend_price_per_hour;
        }

        return $this->price_per_hour;
    }

    public function isAvailableAt($date, $timeSlotId): bool
    {
        return !$this->bookings()
            ->where('booking_date', $date)
            ->where('time_slot_id', $timeSlotId)
            ->whereNotIn('booking_status', ['cancelled', 'no_show'])
            ->exists();
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }
}