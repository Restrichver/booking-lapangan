<?php

namespace App\Filament\Resources\Courts;

use App\Filament\Resources\Courts\Pages;
use App\Models\Court;
use App\Models\CourtType;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions;

class CourtResource extends Resource
{
    protected static ?string $model = Court::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = 'Lapangan';

    protected static ?string $modelLabel = 'Lapangan';

    protected static ?string $pluralModelLabel = 'Lapangan';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 2;

    // ✅ FIX: Form → Schema
    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                \Filament\Schemas\Components\Section::make('Informasi Dasar')
                    ->schema([
                        Forms\Components\Select::make('court_type_id')
                            ->label('Tipe Lapangan')
                            ->relationship('courtType', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nama Tipe')
                                    ->required(),
                                Forms\Components\Textarea::make('description')
                                    ->label('Deskripsi'),
                            ]),

                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lapangan')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Lapangan A, Court 1, dll'),

                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->placeholder('Deskripsi singkat tentang lapangan ini...')
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('image')
                            ->label('Foto Lapangan')
                            ->image()
                            ->disk('public') // 🔥 INI KUNCI
                            ->directory('courts')
                            ->visibility('public')
                            ->directory('courts')
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->columnSpanFull()
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Harga dan Kapasitas')
                    ->schema([
                        Forms\Components\TextInput::make('price_per_hour')
                            ->label('Harga per Jam (Weekday)')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->placeholder('150000'),

                        Forms\Components\TextInput::make('weekend_price_per_hour')
                            ->label('Harga per Jam (Weekend)')
                            ->numeric()
                            ->prefix('Rp')
                            ->placeholder('200000')
                            ->helperText('Kosongkan jika sama dengan harga weekday'),

                        Forms\Components\TextInput::make('capacity')
                            ->label('Kapasitas Pemain')
                            ->numeric()
                            ->default(4)
                            ->suffix('orang')
                            ->minValue(1)
                            ->maxValue(20),

                        Forms\Components\Toggle::make('is_available')
                            ->label('Tersedia untuk Booking')
                            ->default(true)
                            ->helperText('Nonaktifkan jika lapangan sedang maintenance'),
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Fasilitas')
                    ->schema([
                        Forms\Components\CheckboxList::make('facilities')
                            ->label('Fasilitas yang Tersedia')
                            ->options([
                                'lighting' => '💡 Pencahayaan',
                                'ac' => '❄️ Air Conditioner',
                                'wifi' => '📶 WiFi',
                                'locker' => '🔐 Locker Room',
                                'shower' => '🚿 Shower',
                                'parking' => '🅿️ Parkir',
                                'toilet' => '🚻 Toilet',
                                'waiting_room' => '🪑 Ruang Tunggu',
                                'water_dispenser' => '💧 Dispenser Air',
                                'sound_system' => '🔊 Sound System',
                            ])
                            ->columns(3)
                            ->gridDirection('row'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Foto')
                    ->getStateUsing(fn($record) => asset('storage/' . $record->image))
                    ->circular()
                    ->defaultImageUrl(asset('images/default-court.png')),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Lapangan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('courtType.name')
                    ->label('Tipe')
                    ->badge()
                    ->color('info')
                    ->searchable(),

                Tables\Columns\TextColumn::make('price_per_hour')
                    ->label('Harga/Jam')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('weekend_price_per_hour')
                    ->label('Harga Weekend')
                    ->money('IDR')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('capacity')
                    ->label('Kapasitas')
                    ->suffix(' orang')
                    ->sortable(),

                Tables\Columns\TextColumn::make('facilities')
                    ->label('Fasilitas')
                    ->badge()
                    ->separator(',')
                    ->limitList(3)
                    ->expandableLimitedList(),

                Tables\Columns\IconColumn::make('is_available')
                    ->label('Tersedia')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('bookings_count')
                    ->label('Total Booking')
                    ->counts('bookings')
                    ->badge()
                    ->color('success')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('court_type_id')
                    ->label('Tipe Lapangan')
                    ->relationship('courtType', 'name')
                    ->preload(),

                Tables\Filters\TernaryFilter::make('is_available')
                    ->label('Ketersediaan')
                    ->boolean()
                    ->trueLabel('Tersedia')
                    ->falseLabel('Tidak Tersedia')
                    ->placeholder('Semua'),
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
                    Actions\BulkAction::make('markAvailable')
                        ->label('Tandai Tersedia')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn($records) => $records->each->update(['is_available' => true]))
                        ->requiresConfirmation(),
                    Actions\BulkAction::make('markUnavailable')
                        ->label('Tandai Tidak Tersedia')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(fn($records) => $records->each->update(['is_available' => false]))
                        ->requiresConfirmation(),
                ]),
            ])
            ->emptyStateHeading('Belum ada lapangan')
            ->emptyStateDescription('Mulai dengan menambahkan lapangan pertama.')
            ->emptyStateIcon('heroicon-o-building-office');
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
            'index' => Pages\ListCourts::route('/'),
            'create' => Pages\CreateCourt::route('/create'),
            'edit' => Pages\EditCourt::route('/{record}/edit'),
        ];
    }
}
