<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TodayBookings extends BaseWidget
{
    protected static ?string $heading = 'Booking Hari Ini';
    protected static ?int $sort = 3;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Booking::query()
                    ->whereDate('booking_date', today())
                    ->with(['court', 'member', 'timeSlot'])
                    ->orderBy('time_slot_id')
            )
            ->columns([
                Tables\Columns\TextColumn::make('booking_code')
                    ->label('Kode Booking')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('member.name')
                    ->label('Member')
                    ->searchable(),

                Tables\Columns\TextColumn::make('court.name')
                    ->label('Lapangan')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('timeSlot.formatted_slot')
                    ->label('Waktu'),

                Tables\Columns\TextColumn::make('total_price')
                    ->label('Total')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'refunded' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('booking_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'pending' => 'warning',
                        'completed' => 'info',
                        'cancelled' => 'danger',
                        'no_show' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Belum ada booking hari ini')
            ->emptyStateDescription('Booking akan muncul di sini setelah ada reservasi baru.')
            ->emptyStateIcon('heroicon-o-calendar');
    }
}