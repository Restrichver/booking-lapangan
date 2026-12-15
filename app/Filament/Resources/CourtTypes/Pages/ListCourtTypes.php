<?php

namespace App\Filament\Resources\CourtTypes\Pages;

use App\Filament\Resources\CourtTypes\CourtTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCourtTypes extends ListRecords
{
    protected static string $resource = CourtTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
