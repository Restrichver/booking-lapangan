<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transactions') && ! Schema::hasColumn('transactions', 'midtrans_transaction_id')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->string('midtrans_transaction_id')->nullable();
            });
        }

        if (! Schema::hasTable('bookings')) {
            return;
        }

        if (! Schema::hasColumn('bookings', 'midtrans_transaction_id')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->string('midtrans_transaction_id')->nullable();
            });
        }

        if (! Schema::hasColumn('bookings', 'transaction_id')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->unsignedBigInteger('transaction_id')->nullable();
            });
        }

        // Older versions stored both the internal transaction ID and Midtrans'
        // external transaction ID in the same string column. Preserve external
        // values in a dedicated column before converting the internal FK to BIGINT.
        $type = strtolower(Schema::getColumnType('bookings', 'transaction_id'));

        if (in_array($type, ['string', 'varchar', 'text', 'char'], true)) {
            $rows = DB::table('bookings')
                ->whereNotNull('transaction_id')
                ->get(['id', 'transaction_id', 'midtrans_transaction_id']);

            foreach ($rows as $row) {
                $value = trim((string) $row->transaction_id);
                $isInternalReference = $value !== ''
                    && ctype_digit($value)
                    && DB::table('transactions')->where('id', (int) $value)->exists();

                if (! $isInternalReference) {
                    DB::table('bookings')->where('id', $row->id)->update([
                        'midtrans_transaction_id' => $row->midtrans_transaction_id ?: ($value ?: null),
                        'transaction_id' => null,
                    ]);
                }
            }

            Schema::table('bookings', function (Blueprint $table): void {
                $table->unsignedBigInteger('transaction_id')->nullable()->change();
            });
        }

        // Orphan numeric IDs cannot become valid foreign keys; retain the
        // booking but clear only the broken internal reference.
        DB::table('bookings')
            ->whereNotNull('transaction_id')
            ->whereNotIn('transaction_id', DB::table('transactions')->select('id'))
            ->update(['transaction_id' => null]);

        $hasTransactionForeignKey = collect(Schema::getForeignKeys('bookings'))
            ->contains(fn (array $foreignKey) => in_array('transaction_id', $foreignKey['columns'] ?? [], true));

        if (! $hasTransactionForeignKey) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->foreign('transaction_id')
                    ->references('id')
                    ->on('transactions')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Intentionally irreversible: the up() migration may move historic
        // Midtrans identifiers out of bookings.transaction_id. Dropping the new
        // columns on rollback would permanently discard those payment references.
    }
};
