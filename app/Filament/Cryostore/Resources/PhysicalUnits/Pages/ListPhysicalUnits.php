<?php

namespace App\Filament\Cryostore\Resources\PhysicalUnits\Pages;

use App\Filament\Cryostore\Resources\PhysicalUnits\PhysicalUnitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPhysicalUnits extends ListRecords
{
    protected static string $resource = PhysicalUnitResource::class;

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
