<?php

namespace App\Filament\Resources\CourtTypes;

use App\Filament\Resources\CourtTypes\Pages;
use App\Models\CourtType;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CourtTypeResource extends Resource
{
    protected static ?string $model = CourtType::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Tipe Lapangan';

    protected static ?string $modelLabel = 'Tipe Lapangan';

    protected static ?string $pluralModelLabel = 'Tipe Lapangan';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 1;

    // ✅ FIX DI SINI (Form -> Schema)
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Informasi Tipe Lapangan')
                    ->description('Masukkan detail tipe lapangan yang tersedia')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Tipe')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Tenis Indoor, Padel, dll')
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->placeholder('Jelaskan tentang tipe lapangan ini...')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('icon')
                            ->label('Icon/Emoji')
                            ->maxLength(50)
                            ->placeholder('🎾 atau nama heroicon')
                            ->helperText('Masukkan emoji atau nama icon dari Heroicons'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->helperText('Nonaktifkan jika tipe lapangan ini tidak tersedia sementara'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('icon')
                    ->label('')
                    ->searchable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Tipe')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('description')
                    ->label('Deskripsi')
                    ->limit(50)
                    ->tooltip(
                        fn(Tables\Columns\TextColumn $column): ?string =>
                        strlen($column->getState()) > 50 ? $column->getState() : null
                    ),

                Tables\Columns\TextColumn::make('courts_count')
                    ->label('Jumlah Lapangan')
                    ->counts('courts')
                    ->badge()
                    ->color('info'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->boolean()
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif')
                    ->placeholder('Semua'),
            ])
            ->actions([
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada tipe lapangan')
            ->emptyStateDescription('Mulai dengan menambahkan tipe lapangan pertama.')
            ->emptyStateIcon('heroicon-o-tag');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourtTypes::route('/'),
            'create' => Pages\CreateCourtType::route('/create'),
            'edit' => Pages\EditCourtType::route('/{record}/edit'),
        ];
    }
}
