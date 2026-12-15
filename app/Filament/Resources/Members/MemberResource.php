<?php

namespace App\Filament\Resources\Members;

use App\Filament\Resources\Members\Pages;
use App\Models\Member;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions;

class MemberResource extends Resource
{
    protected static ?string $model = Member::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Member';

    protected static ?string $modelLabel = 'Member';

    protected static ?string $pluralModelLabel = 'Member';

    protected static string|\UnitEnum|null $navigationGroup = 'Booking Management';

    protected static ?int $navigationSort = 2;

    // ✅ Form → Schema
    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                \Filament\Schemas\Components\Section::make('Informasi Pribadi')
                    ->schema([
                        Forms\Components\FileUpload::make('profile_photo')
                            ->label('Foto Profil')
                            ->image()
                            ->avatar()
                            ->directory('members')
                            ->imageEditor()
                            ->circleCropper()
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Forms\Components\TextInput::make('phone')
                            ->label('No. Telepon')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->placeholder('08xxxxxxxxxx'),

                        Forms\Components\DatePicker::make('date_of_birth')
                            ->label('Tanggal Lahir')
                            ->native(false)
                            ->displayFormat('d F Y')
                            ->maxDate(now()->subYears(10)),

                        Forms\Components\Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options([
                                'male' => 'Laki-laki',
                                'female' => 'Perempuan',
                            ])
                            ->native(false),

                        Forms\Components\Textarea::make('address')
                            ->label('Alamat')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Membership')
                    ->schema([
                        Forms\Components\Select::make('membership_type')
                            ->label('Tipe Membership')
                            ->options([
                                'regular' => '⚪ Regular (Tanpa Diskon)',
                                'silver' => '🥈 Silver (Diskon 10%)',
                                'gold' => '🥇 Gold (Diskon 15%)',
                                'platinum' => '💎 Platinum (Diskon 20%)',
                            ])
                            ->default('regular')
                            ->native(false)
                            ->required(),

                        Forms\Components\DatePicker::make('membership_expired_at')
                            ->label('Masa Berlaku Sampai')
                            ->native(false)
                            ->displayFormat('d F Y')
                            ->minDate(now())
                            ->helperText('Kosongkan untuk member regular'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Member Aktif')
                            ->default(true),
                    ])->columns(3),

                \Filament\Schemas\Components\Section::make('Statistik')
                    ->schema([
                        Forms\Components\Placeholder::make('total_bookings_display')
                            ->label('Total Booking')
                            ->content(fn (?Member $record): string => $record ? $record->total_bookings . ' kali' : '0 kali'),

                        Forms\Components\Placeholder::make('total_spent_display')
                            ->label('Total Pengeluaran')
                            ->content(fn (?Member $record): string => $record ? 'Rp ' . number_format($record->total_spent, 0, ',', '.') : 'Rp 0'),

                        Forms\Components\Placeholder::make('member_since')
                            ->label('Member Sejak')
                            ->content(fn (?Member $record): string => $record ? $record->created_at->format('d F Y') : '-'),
                    ])
                    ->columns(3)
                    ->hidden(fn (?Member $record): bool => $record === null),

                \Filament\Schemas\Components\Section::make('Akun Login')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Hubungkan dengan Akun User')
                            ->relationship('user', 'email')
                            ->searchable()
                            ->preload()
                            ->helperText('Opsional. Hubungkan member dengan akun user untuk login ke sistem.'),
                    ])
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('profile_photo')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->name) . '&color=7F9CF5&background=EBF4FF'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-o-envelope'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Telepon')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-o-phone'),

                Tables\Columns\TextColumn::make('membership_type')
                    ->label('Membership')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'regular' => 'Regular',
                        'silver' => 'Silver',
                        'gold' => 'Gold',
                        'platinum' => 'Platinum',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'regular' => 'gray',
                        'silver' => 'info',
                        'gold' => 'warning',
                        'platinum' => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('membership_expired_at')
                    ->label('Expired')
                    ->date('d M Y')
                    ->placeholder('∞')
                    ->color(fn (?Member $record): string =>
                        $record && $record->membership_expired_at && $record->membership_expired_at->isPast()
                            ? 'danger'
                            : 'success'
                    )
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('total_bookings')
                    ->label('Booking')
                    ->suffix('x')
                    ->sortable()
                    ->color('info'),

                Tables\Columns\TextColumn::make('total_spent')
                    ->label('Total Spent')
                    ->money('IDR')
                    ->sortable()
                    ->color('success'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('membership_type')
                    ->label('Tipe Membership')
                    ->options([
                        'regular' => 'Regular',
                        'silver' => 'Silver',
                        'gold' => 'Gold',
                        'platinum' => 'Platinum',
                    ]),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),

                Tables\Filters\Filter::make('expired_membership')
                    ->label('Membership Expired')
                    ->query(fn (Builder $query): Builder => $query->where('membership_expired_at', '<', now())),
            ])
            ->actions([
                Actions\ActionGroup::make([
                    Actions\ViewAction::make(),
                    Actions\EditAction::make(),
                    Actions\Action::make('upgradeMembership')
                        ->label('Upgrade Membership')
                        ->icon('heroicon-o-arrow-up-circle')
                        ->color('success')
                        ->form([
                            Forms\Components\Select::make('membership_type')
                                ->label('Tipe Membership Baru')
                                ->options([
                                    'silver' => 'Silver (Diskon 10%)',
                                    'gold' => 'Gold (Diskon 15%)',
                                    'platinum' => 'Platinum (Diskon 20%)',
                                ])
                                ->required(),
                            Forms\Components\DatePicker::make('expired_at')
                                ->label('Berlaku Sampai')
                                ->required()
                                ->minDate(now()),
                        ])
                        ->action(function (Member $record, array $data) {
                            $record->update([
                                'membership_type' => $data['membership_type'],
                                'membership_expired_at' => $data['expired_at'],
                            ]);
                        }),
                    Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada member')
            ->emptyStateDescription('Member akan muncul setelah ada pendaftaran.')
            ->emptyStateIcon('heroicon-o-users');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMembers::route('/'),
            'create' => Pages\CreateMember::route('/create'),
            'view' => Pages\ViewMember::route('/{record}'),
            'edit' => Pages\EditMember::route('/{record}/edit'),
        ];
    }
}