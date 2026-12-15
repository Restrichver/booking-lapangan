<?php

namespace App\Filament\Resources\Bookings;

use App\Filament\Resources\Bookings\Pages;
use App\Models\Booking;
use App\Models\Court;
use App\Models\TimeSlot;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Booking';

    protected static ?string $modelLabel = 'Booking';

    protected static ?string $pluralModelLabel = 'Booking';

    protected static string|\UnitEnum|null $navigationGroup = 'Booking Management';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('payment_status', 'pending')->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                \Filament\Schemas\Components\Section::make('Informasi Booking')
                    ->schema([
                        Forms\Components\TextInput::make('booking_code')
                            ->label('Kode Booking')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Otomatis di-generate')
                            ->helperText('Kode akan di-generate otomatis saat booking dibuat'),

                        Forms\Components\Select::make('member_id')
                            ->label('Member')
                            ->relationship('member', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nama')
                                    ->required(),
                                Forms\Components\TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->required(),
                                Forms\Components\TextInput::make('phone')
                                    ->label('Telepon')
                                    ->required(),
                            ]),

                        Forms\Components\Select::make('court_id')
                            ->label('Lapangan')
                            ->options(Court::where('is_available', true)->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($set) {
                                $set('base_price', null);
                            }),

                        Forms\Components\DatePicker::make('booking_date')
                            ->label('Tanggal Booking')
                            ->required()
                            ->native(false)
                            ->displayFormat('l, d F Y')
                            ->minDate(now())
                            ->reactive()

                            ->disabledDates(function ($get) {

                                $courtId = $get('court_id');

                                if (!$courtId) return [];

                                $disabledDates = [];

                                // 🔥 ambil semua tanggal yang ada booking
                                $dates = \App\Models\Booking::where('court_id', $courtId)
                                    ->pluck('booking_date')
                                    ->unique();

                                foreach ($dates as $date) {

                                    $totalSlots = \App\Models\TimeSlot::where('is_active', true)->count();

                                    $bookedCount = \App\Models\Booking::where('court_id', $courtId)
                                        ->where('booking_date', $date)
                                        ->count();

                                    // 🔥 kalau penuh → disable
                                    if ($bookedCount >= $totalSlots) {
                                        $disabledDates[] = $date;
                                    }
                                }

                                return $disabledDates;
                            })

                            ->afterStateUpdated(function ($set, $get) {
                                self::calculatePrice($set, $get);
                            }),

                        Forms\Components\Select::make('time_slot_id')
                            ->label('Slot Waktu')
                            ->multiple()
                            ->reactive()
                            ->disabled(fn($get) => !$get('booking_date') || !$get('court_id'))

                            ->options(function ($get) {

                                $date = $get('booking_date');
                                $courtId = $get('court_id');

                                if (!$date || !$courtId) {
                                    return [];
                                }

                                $booked = Booking::where('booking_date', $date)
                                    ->where('court_id', $courtId)
                                    ->pluck('time_slot_id')
                                    ->flatten()
                                    ->toArray();
                                return \App\Models\TimeSlot::where('is_active', true)
                                    ->orderBy('start_time')
                                    ->get()
                                    ->mapWithKeys(function ($slot) use ($booked) {
                                        return [
                                            $slot->id => $slot->display_name .
                                                (in_array($slot->id, $booked) ? ' ❌ FULL' : ' ✅')
                                        ];
                                    });
                            })

                            ->disableOptionWhen(function ($value, $get) {

                                $date = $get('booking_date');
                                $courtId = $get('court_id');

                                if (!$date || !$courtId) return false;

                                return \App\Models\Booking::where('booking_date', $date)
                                    ->where('court_id', $courtId)
                                    ->where('time_slot_id', $value)
                                    ->exists();
                            })

                            ->searchable()
                            ->required()
                            ->afterStateUpdated(function ($set, $get) {
                                self::calculatePrice($set, $get);
                            }),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->placeholder('Catatan tambahan untuk booking ini...')
                            ->columnSpanFull(),
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Kalkulasi Harga')
                    ->schema([
                        Forms\Components\TextInput::make('base_price')
                            ->label('Harga Dasar')
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(true),

                        Forms\Components\TextInput::make('additional_charges')
                            ->label('Biaya Tambahan')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->reactive()
                            ->afterStateUpdated(function ($set, $get) {
                                self::calculateTotal($set, $get);
                            }),

                        Forms\Components\TextInput::make('discount')
                            ->label('Diskon')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->reactive()
                            ->afterStateUpdated(function ($set, $get) {
                                self::calculateTotal($set, $get);
                            }),

                        Forms\Components\TextInput::make('total_price')
                            ->label('Total Harga')
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(true),
                    ])->columns(4),

                \Filament\Schemas\Components\Section::make('Status')
                    ->schema([
                        Forms\Components\Select::make('payment_status')
                            ->label('Status Pembayaran')
                            ->options([
                                'pending' => 'Pending',
                                'paid' => 'Paid',
                                'failed' => 'Failed',
                                'refunded' => 'Refunded',
                                'expired' => 'Expired',
                            ])
                            ->default('pending')
                            ->required()
                            ->native(false),

                        Forms\Components\Select::make('booking_status')
                            ->label('Status Booking')
                            ->options([
                                'pending' => 'Pending',
                                'confirmed' => 'Confirmed',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                                'no_show' => 'No Show',
                            ])
                            ->default('pending')
                            ->required()
                            ->native(false),

                        Forms\Components\Select::make('payment_method')
                            ->label('Metode Pembayaran')
                            ->options([
                                'cash' => 'Cash',
                                'transfer' => 'Bank Transfer',
                                'midtrans' => 'Midtrans',
                                'qris' => 'QRIS',
                            ])
                            ->native(false),

                        Forms\Components\Select::make('transaction_id')
                            ->label('Transaksi')
                            ->relationship('transaction', 'transaction_code')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                    ])->columns(4),

                \Filament\Schemas\Components\Section::make('Pembatalan')
                    ->schema([
                        Forms\Components\Textarea::make('cancellation_reason')
                            ->label('Alasan Pembatalan')
                            ->rows(2),

                        Forms\Components\DateTimePicker::make('cancelled_at')
                            ->label('Waktu Pembatalan')
                            ->native(false),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->visible(fn($get) => $get('booking_status') === 'cancelled'),
            ]);
    }

    protected static function calculatePrice($set, $get): void
    {
        $courtId = $get('court_id');
        $bookingDate = $get('booking_date');
        $timeSlotIds = $get('time_slot_id') ?? [];

        if (!$courtId || !$bookingDate || empty($timeSlotIds)) {
            return;
        }

        $court = Court::find($courtId);

        if (!$court) {
            return;
        }

        // 🔥 harga dasar (weekday/weekend)
        $basePrice = $court->getPriceForDate($bookingDate);

        $totalBase = 0;

        // 🔥 loop tiap slot
        foreach ($timeSlotIds as $slotId) {

            $slot = TimeSlot::find($slotId);

            if (!$slot) continue;

            $price = $basePrice;

            // 🔥 kalau prime time → tambah surcharge
            if ($slot->is_prime_time) {
                $price += $slot->prime_time_surcharge;
            }

            $totalBase += $price;
        }

        // 🔥 ini tetap dipakai di tutorial
        $set('base_price', $totalBase);

        // 🔥 tetap pakai function lama (AMAN)
        self::calculateTotal($set, $get);
    }

    protected static function calculateTotal($set, $get): void
    {
        $basePrice = floatval($get('base_price') ?? 0);
        $additionalCharges = floatval($get('additional_charges') ?? 0);
        $discount = floatval($get('discount') ?? 0);

        $total = $basePrice + $additionalCharges - $discount;

        $set('total_price', max(0, $total));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('booking_code')
                    ->label('Kode')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('member.name')
                    ->label('Member')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('court.name')
                    ->label('Lapangan')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('booking_date')
                    ->label('Tanggal')
                    ->date('D, d M Y')
                    ->sortable()
                    ->color(fn($state) => $state < now()->toDateString() ? 'gray' : 'success'),

                Tables\Columns\TextColumn::make('timeSlot.formatted_slot')
                    ->label('Waktu'),

                Tables\Columns\TextColumn::make('total_price')
                    ->label('Total')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->badge(),

                Tables\Columns\TextColumn::make('booking_status')
                    ->label('Status')
                    ->badge(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('booking_date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('court_id')
                    ->label('Lapangan')
                    ->relationship('court', 'name'),

                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Status Pembayaran'),

                Tables\Filters\SelectFilter::make('booking_status')
                    ->label('Status Booking'),

                Tables\Filters\Filter::make('today')
                    ->query(fn(Builder $query): Builder => $query->whereDate('booking_date', today()))
                    ->toggle(),
            ])
            ->actions([
                Actions\ActionGroup::make([
                    Actions\ViewAction::make(),
                    Actions\EditAction::make(),
                    Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada booking')
            ->emptyStateDescription('Booking akan muncul setelah ada reservasi.')
            ->emptyStateIcon('heroicon-o-calendar-days');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'create' => Pages\CreateBooking::route('/create'),
            'view' => Pages\ViewBooking::route('/{record}'),
            'edit' => Pages\EditBooking::route('/{record}/edit'),
        ];
    }
}
