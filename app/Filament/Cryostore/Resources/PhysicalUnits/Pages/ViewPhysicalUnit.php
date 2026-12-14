<?php

namespace App\Filament\Cryostore\Resources\PhysicalUnits\Pages;

use App\Filament\Cryostore\Resources\PhysicalUnits\PhysicalUnitResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPhysicalUnit extends ViewRecord
{
    protected static string $resource = PhysicalUnitResource::class;

    #[\Override]
    public function getTitle(): string
    {
        return 'Physical Unit: '.$this->record->name;
    }

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
