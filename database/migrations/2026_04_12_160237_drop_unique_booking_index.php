
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bookings')) {
            return;
        }

        // 1. Pastikan foreign key court_id memiliki
        // indeks tersendiri sebelum indeks gabungan dihapus.
        $indexes = collect(Schema::getIndexes('bookings'));

        $hasCourtIdIndex = $indexes->contains(
            fn (array $index): bool =>
                ($index['columns'] ?? []) === ['court_id']
        );

        if (!$hasCourtIdIndex) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->index(
                    'court_id',
                    'bookings_court_id_support_index'
                );
            });
        }

        // 2. Cari unique index gabungan.
        $indexes = collect(Schema::getIndexes('bookings'));

        $uniqueSlotIndex = $indexes->first(
            fn (array $index): bool =>
                ($index['unique'] ?? false)
                && ($index['columns'] ?? []) === [
                    'court_id',
                    'time_slot_id',
                    'booking_date'
                ]
        );

        // 3. Hapus unique index setelah indeks court_id tersedia.
        if ($uniqueSlotIndex) {
            Schema::table('bookings', function (Blueprint $table) use ($uniqueSlotIndex) {
                $table->dropUnique($uniqueSlotIndex['name']);
            });
        }

        // 4. Buat non-unique lookup index untuk pencarian booking.
        $indexes = collect(Schema::getIndexes('bookings'));

        $hasLookupIndex = $indexes->contains(
            fn (array $index): bool =>
                !($index['unique'] ?? false)
                && ($index['columns'] ?? []) === [
                    'court_id',
                    'time_slot_id',
                    'booking_date'
                ]
        );

        if (!$hasLookupIndex) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->index(
                    ['court_id', 'time_slot_id', 'booking_date'],
                    'booking_slot_lookup'
                );
            });
        }
    }

    public function down(): void
    {
        // Indeks lookup dipertahankan untuk mendukung
        // pemesanan ulang slot yang sudah dibatalkan.
    }
};
