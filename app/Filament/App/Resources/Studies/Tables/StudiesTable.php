<?php

namespace App\Filament\App\Resources\Studies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('identifier')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('team.name')
                    ->label('Team')
                    ->searchable(),
                TextColumn::make('specimens_count')
                    ->label('Specimens')
                    ->counts('specimens')
                    ->numeric()
                    ->badge()
                    ->color(fn($state): string => $state > 0 ? 'primary' : 'gray'),
                TextColumn::make('assays_count')
                    ->label('Assays')
                    ->counts('assays')
                    ->numeric()
                    ->badge()
                    ->color(fn($state): string => $state > 0 ? 'primary' : 'gray'),
                TextColumn::make('public_release_date')
                    ->date('Y-m-d')
                    ->sortable(),
                // TextColumn::make('studyfile')
                //     ->label('Study File')
                //     ->searchable(),
                IconColumn::make('locked')
                    ->boolean()
                    ->label('Specimen Lock')
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-lock-open')
                    ->trueColor('warning')
                    ->falseColor('success'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
