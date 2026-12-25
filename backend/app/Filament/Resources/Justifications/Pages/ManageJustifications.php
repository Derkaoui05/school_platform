<?php

namespace App\Filament\Resources\Justifications\Pages;

use App\Filament\Resources\Justifications\JustificationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageJustifications extends ManageRecords
{
    protected static string $resource = JustificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
