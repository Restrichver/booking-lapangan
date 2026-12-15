<?php

namespace App\Filament\Resources\CourtTypes\Pages;

use App\Filament\Resources\CourtTypes\CourtTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCourtType extends EditRecord
{
    protected static string $resource = CourtTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
