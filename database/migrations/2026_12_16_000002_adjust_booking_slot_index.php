<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('bookings'));
        $uniqueIndex = $indexes->first(fn (array $index): bool =>
            ($index['unique'] ?? false)
            && ($index['columns'] ?? []) === ['court_id', 'time_slot_id', 'booking_date']
        );

        if ($uniqueIndex) {
            Schema::table('bookings', function (Blueprint $table) use ($uniqueIndex): void {
                $table->dropUnique($uniqueIndex['name']);
            });
        }

        $indexes = collect(Schema::getIndexes('bookings'));
        $hasLookupIndex = $indexes->contains(fn (array $index): bool =>
            ! ($index['unique'] ?? false)
            && ($index['columns'] ?? []) === ['court_id', 'time_slot_id', 'booking_date']
        );

        if (! $hasLookupIndex) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->index(['court_id', 'time_slot_id', 'booking_date'], 'booking_slot_lookup');
            });
        }
    }

    public function down(): void
    {
        // Keep the non-unique lookup index so cancelled time slots remain reusable.
    }
};
