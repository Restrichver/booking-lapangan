<?php

namespace App\Filament\Resources\TimeSlots;

use App\Filament\Resources\TimeSlots\Pages;
use App\Models\TimeSlot;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions;

class TimeSlotResource extends Resource
{
    protected static ?string $model = TimeSlot::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Slot Waktu';

    protected static ?string $modelLabel = 'Slot Waktu';

    protected static ?string $pluralModelLabel = 'Slot Waktu';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 3;

    // ✅ cuma ini yang berubah (Form -> Schema)
    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                \Filament\Schemas\Components\Section::make('Pengaturan Waktu')
                    ->schema([
                        Forms\Components\TimePicker::make('start_time')
                            ->label('Jam Mulai')
                            ->required()
                            ->seconds(false)
                            ->displayFormat('H:i')
                            ->native(false),

                        Forms\Components\TimePicker::make('end_time')
                            ->label('Jam Selesai')
                            ->required()
                            ->seconds(false)
                            ->displayFormat('H:i')
                            ->native(false)
                            ->after('start_time'),

                        Forms\Components\TextInput::make('label')
                            ->label('Label (Opsional)')
                            ->maxLength(50)
                            ->placeholder('Contoh: Pagi, Siang, Sore, Malam')
                            ->helperText('Label tambahan untuk memudahkan identifikasi'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Pengaturan Prime Time')
                    ->description('Prime time adalah jam-jam sibuk dengan harga tambahan')
                    ->schema([
                        Forms\Components\Toggle::make('is_prime_time')
                            ->label('Ini adalah Prime Time')
                            ->reactive()
                            ->helperText('Aktifkan jika slot ini termasuk jam sibuk'),

                        Forms\Components\TextInput::make('prime_time_surcharge')
                            ->label('Biaya Tambahan Prime Time')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->placeholder('50000')
                            ->visible(fn ($get) => $get('is_prime_time'))
                            ->helperText('Biaya tambahan yang dikenakan saat prime time'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('label')
                    ->label('Label')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('start_time')
                    ->label('Jam Mulai')
                    ->time('H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('end_time')
                    ->label('Jam Selesai')
                    ->time('H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('formatted_slot')
                    ->label('Slot Waktu')
                    ->badge()
                    ->color('info')
                    ->weight('bold'),

                Tables\Columns\IconColumn::make('is_prime_time')
                    ->label('Prime Time')
                    ->boolean()
                    ->trueIcon('heroicon-o-fire')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('prime_time_surcharge')
                    ->label('Biaya Tambahan')
                    ->money('IDR')
                    ->placeholder('-')
                    ->color(fn ($state) => $state > 0 ? 'warning' : 'gray'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('bookings_count')
                    ->label('Digunakan')
                    ->counts('bookings')
                    ->suffix('x')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('start_time', 'asc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_prime_time')
                    ->label('Prime Time')
                    ->boolean()
                    ->trueLabel('Prime Time')
                    ->falseLabel('Regular')
                    ->placeholder('Semua'),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif')
                    ->placeholder('Semua'),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\BulkAction::make('setPrimeTime')
                        ->label('Set Prime Time')
                        ->icon('heroicon-o-fire')
                        ->color('warning')
                        ->form([
                            Forms\Components\TextInput::make('surcharge')
                                ->label('Biaya Tambahan')
                                ->numeric()
                                ->prefix('Rp')
                                ->required(),
                        ])
                        ->action(function ($records, array $data) {
                            $records->each->update([
                                'is_prime_time' => true,
                                'prime_time_surcharge' => $data['surcharge'],
                            ]);
                        })
                        ->requiresConfirmation(),
                ]),
            ])
            ->emptyStateHeading('Belum ada slot waktu')
            ->emptyStateDescription('Buat slot waktu untuk jadwal booking.')
            ->emptyStateIcon('heroicon-o-clock');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTimeSlots::route('/'),
            'create' => Pages\CreateTimeSlot::route('/create'),
            'edit' => Pages\EditTimeSlot::route('/{record}/edit'),
        ];
    }
}