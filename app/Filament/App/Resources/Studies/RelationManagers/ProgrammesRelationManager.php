<?php

namespace App\Filament\App\Resources\Studies\RelationManagers;

use App\Filament\App\Resources\Teams\Resources\Programmes\ProgrammeResource;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ProgrammesRelationManager extends RelationManager
{
    protected static string $relationship = 'programmes';

    protected static ?string $relatedResource = ProgrammeResource::class;

    #[\Override]
    public function isReadOnly(): bool
    {
        return Auth::user()->cannot('update', $this->getOwnerRecord());
    }

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make(),
            ]);
    }
}
