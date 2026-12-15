<?php

namespace App\Filament\Resources\Bookings\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('booking_code')
                    ->required(),
                Select::make('court_id')
                    ->relationship('court', 'name')
                    ->required(),
                Select::make('member_id')
                    ->relationship('member', 'name')
                    ->required(),
                Select::make('time_slot_id')
                    ->relationship('timeSlot', 'id')
                    ->required(),
                DatePicker::make('booking_date')
                    ->required(),
                TextInput::make('base_price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('additional_charges')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('discount')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('total_price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                Select::make('payment_status')
                    ->options([
            'pending' => 'Pending',
            'paid' => 'Paid',
            'failed' => 'Failed',
            'refunded' => 'Refunded',
            'expired' => 'Expired',
        ])
                    ->default('pending')
                    ->required(),
                Select::make('booking_status')
                    ->options([
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'no_show' => 'No show',
        ])
                    ->default('pending')
                    ->required(),
                TextInput::make('payment_method')
                    ->default(null),
                Select::make('transaction_id')
                    ->relationship('transaction', 'transaction_code')
                    ->searchable()
                    ->preload()
                    ->default(null),
                DateTimePicker::make('paid_at'),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('cancellation_reason')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('cancelled_at'),
            ]);
    }
}
