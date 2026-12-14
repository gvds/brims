<?php

namespace App\Filament\Cryostore\Resources\UnitDefinitions\Pages;

use App\Filament\Cryostore\Resources\UnitDefinitions\UnitDefinitionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUnitDefinitions extends ListRecords
{
    protected static string $resource = UnitDefinitionResource::class;

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
