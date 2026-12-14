<?php

namespace App\Filament\Project\Resources\StorageAllocations\Pages;

use App\Filament\Project\Resources\StorageAllocations\StorageAllocationResource;
use App\Models\Project;
use App\Models\VirtualUnit;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class StorageAvailability extends Page implements HasTable
{
    use \Filament\Tables\Concerns\InteractsWithTable;

    protected static string $resource = StorageAllocationResource::class;

    protected string $view = 'filament.project.resources.storage-allocations.pages.storage-availability';

    public ?Project $project = null;

    public function mount(): void
    {
        $this->project = session('currentProject');
    }

    public function table(Table $table): Table
    {

        return $table
            ->query(VirtualUnit::with(['specimentype', 'physicalUnit'])
                ->where('project_id', $this->project->getKey())
                ->whereHas('physicalUnit', function ($query) {
                    $query->where('institution_id', Auth::user()->team->institution_id);
                })
                // ->where('active', true)
                ->withCount([
                    'freeLocations',
                    'usedlocations',
                ]))
            ->columns([
                TextColumn::make('id')
                    ->label('ID'),
                TextColumn::make('storageSpecimenType')
                    ->label('Specimen Type'),
                TextColumn::make('physicalUnit.name')
                    ->label('Physical Unit'),
                TextColumn::make('usedlocations_count')
                    ->label('Used Locations'),
                TextColumn::make('free_locations_count')
                    ->label('Free Locations'),
                IconColumn::make('active')
            ]);
    }
}
