<?php

namespace App\Filament\Resources\Courts\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CourtForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('court_type_id')
                    ->relationship('courtType', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                FileUpload::make('image')
                    ->image(),
                TextInput::make('price_per_hour')
                    ->required()
                    ->numeric(),
                TextInput::make('weekend_price_per_hour')
                    ->numeric()
                    ->default(null),
                TextInput::make('capacity')
                    ->required()
                    ->numeric()
                    ->default(4),
                Textarea::make('facilities')
                    ->default(null)
                    ->columnSpanFull(),
                Toggle::make('is_available')
                    ->required(),
            ]);
    }
}
