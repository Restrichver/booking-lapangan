<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bookings', 'transaction_id')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->unsignedBigInteger('transaction_id')->nullable();
            });
        }

        // Some historical databases already had this column as VARCHAR. The
        // forward repair migration converts it before attaching the foreign key.
        $columnType = strtolower(Schema::getColumnType('bookings', 'transaction_id'));
        if (! in_array($columnType, ['bigint', 'integer', 'unsignedbigint'], true)) {
            return;
        }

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
        if (! Schema::hasTable('bookings')) {
            return;
        }

        $hasTransactionForeignKey = collect(Schema::getForeignKeys('bookings'))
            ->contains(fn (array $foreignKey) => in_array('transaction_id', $foreignKey['columns'] ?? [], true));

        if ($hasTransactionForeignKey) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->dropForeign(['transaction_id']);
            });
        }
    }
};
