<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Model;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $slots = $data['time_slot_id'] ?? [];

        if (empty($slots)) {
            throw new \Exception('Pilih minimal 1 slot waktu');
        }

        $lastBooking = null;

        foreach ($slots as $slotId) {

            // 🔥 CEK DOUBLE BOOKING
            $exists = Booking::where('booking_date', $data['booking_date'])
                ->where('court_id', $data['court_id'])
                ->where('time_slot_id', $slotId)
                ->exists();

            if ($exists) {
                throw new \Exception('Ada slot yang sudah dibooking!');
            }

            // 🔥 DUPLIKASI DATA
            $newData = $data;
            $newData['time_slot_id'] = $slotId;

            // 🔥 SIMPAN PER SLOT
            $lastBooking = Booking::create($newData);
        }

        return $lastBooking;
    }
}