<?php

namespace App\Filament\Project\Resources\Specimens\Tables;

use App\actions\LogSpecimenStatus;
use App\Enums\SpecimenStatus;
use App\Filament\Exports\SpecimenExporter;
use App\Models\Scopes\SubjectEventScope;
use App\Models\Scopes\SubjectScope;
use App\Models\Specimen;
use App\Models\SubjectEvent;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SpecimensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'subjectEvent' => fn ($query) => $query->withoutGlobalScope(SubjectEventScope::class),
                'subjectEvent.subject' => fn ($query) => $query->withoutGlobalScope(SubjectScope::class),
                'subjectEvent.arm',
                'subjectEvent.event',
            ]))
            ->columns([
                TextColumn::make('barcode')
                    ->searchable(isIndividual: true, isGlobal: false),
                TextColumn::make('subjectEvent.subject.subjectID')
                    ->label('Subject ID')
                    ->searchable(
                        query: fn (Builder $query, string $search): Builder => self::searchSubjectEvent($query, 'subject', 'subjects.subjectID', $search),
                        isIndividual: true,
                        isGlobal: false
                    ),
                TextColumn::make('subjectEvent.arm.name')
                    ->label('Arm')
                    ->searchable(
                        query: fn (Builder $query, string $search): Builder => self::searchSubjectEvent($query, 'event.arm', 'arms.name', $search),
                        isIndividual: true,
                        isGlobal: false
                    ),
                TextColumn::make('subjectEvent.event.name')
                    ->searchable(isIndividual: true, isGlobal: false),
                TextColumn::make('specimenType.name')
                    ->label('Type')
                    ->searchable(isIndividual: true, isGlobal: false),
                TextColumn::make('site.name')
                    ->searchable(isIndividual: true, isGlobal: false),
                TextColumn::make('originSite.name')
                    ->label('Origin Site')
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(
                        query: function (Builder $query, string $search): Builder {
                            $matchingStatuses = collect(SpecimenStatus::cases())
                                ->filter(fn ($status): bool => str_contains(strtolower((string) $status->getLabel()), strtolower($search)))
                                ->map(fn ($status) => $status->value);

                            return $query->whereIn('status', $matchingStatuses);
                        },
                        isIndividual: true,
                        isGlobal: false
                    ),
                TextColumn::make('aliquot')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('loggedBy.fullname')
                    ->label('Logged By')
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('loggedAt')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->searchable(isIndividual: true, isGlobal: false),
                TextColumn::make('parentSpecimen.barcode')
                    ->label('Parent Barcode')
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->toggleable(isToggledHiddenByDefault: true),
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
                    BulkAction::make('logUsed')
                        ->label('Log as Used')
                        ->icon(Heroicon::Cog6Tooth)
                        ->action(function (Collection $records): void {
                            try {
                                $specimen_count = (new LogSpecimenStatus)(SpecimenStatus::Used, $records->pluck('barcode')->implode(','));
                                Notification::make()
                                    ->title('Specimens Logged as Used')
                                    ->body($specimen_count.' specimens have been logged as used.')
                                    ->success()
                                    ->send();
                            } catch (\Throwable $th) {
                                Notification::make()
                                    ->title('Error Logging Specimens as Used')
                                    ->body($th->getMessage())
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                        })
                        ->requiresConfirmation(),
                    BulkAction::make('logOut')
                        ->icon(Heroicon::ArrowUpTray)
                        ->action(function (Collection $records): void {
                            try {
                                $specimen_count = (new LogSpecimenStatus)(SpecimenStatus::LoggedOut, $records->pluck('barcode')->implode(','));
                                Notification::make()
                                    ->title('Specimens Logged as Logged Out')
                                    ->body($specimen_count.' specimens have been logged as logged out.')
                                    ->success()
                                    ->send();
                            } catch (\Throwable $th) {
                                Notification::make()
                                    ->title('Error Logging Specimens as Logged Out')
                                    ->body($th->getMessage())
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                        })
                        ->requiresConfirmation(),
                    BulkAction::make('logReturn')
                        ->icon(Heroicon::ArrowDownTray)
                        ->schema([
                            Toggle::make('thawed')
                                ->label('Increment thaw count?')
                                ->default(true)
                                ->onColor('success')
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $thawed = $data['thawed'] ?? false;
                            try {
                                $specimen_count = (new LogSpecimenStatus)(SpecimenStatus::InStorage, $records->pluck('barcode')->implode(','), $thawed);
                                Notification::make()
                                    ->title('Specimens Logged as Returned to Storage')
                                    ->body($specimen_count.' specimens have been logged as returned to storage.')
                                    ->success()
                                    ->send();
                            } catch (\Throwable $th) {
                                Notification::make()
                                    ->title('Error Logging Specimens as Returned to Storage')
                                    ->body($th->getMessage())
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                        })
                        ->requiresConfirmation(),
                    DeleteBulkAction::make()
                        ->label('Delete')
                        ->before(function (DeleteBulkAction $action): void {
                            $records = $action->getSelectedRecords();
                            $specimenIdsWithDerivatives = Specimen::withoutGlobalScopes()
                                ->whereIn('parentSpecimen_id', $records->modelKeys())
                                ->distinct()
                                ->pluck('parentSpecimen_id');
                            $blockedBarcodes = $records
                                ->filter(fn (Specimen $record): bool => $specimenIdsWithDerivatives->contains($record->getKey()))
                                ->pluck('barcode')
                                ->implode(', ');

                            if (! blank($blockedBarcodes)) {
                                Notification::make()
                                    ->title('Cannot delete specimen')
                                    ->body("The following selected specimens cannot be deleted because they have derivative specimens: {$blockedBarcodes}. Delete the derivative specimens first, then try again.")
                                    ->danger()
                                    ->persistent()
                                    ->send();

                                $action->halt();

                                return;
                            }

                            $specimensInStorage = $records
                                ->filter(fn (Specimen $record): bool => $record->status === SpecimenStatus::InStorage);

                            DB::beginTransaction();
                            try {
                                foreach ($specimensInStorage as $specimen) {
                                    if ($specimen->specimenType->storageDestination !== 'Internal') {
                                        continue;
                                    }

                                    $location = $specimen->getStorageLocation();
                                    if (! $location) {
                                        throw new \Exception("Specimen {$specimen->barcode} is marked as In Storage but has no associated storage location.");
                                    }
                                    $location->free();
                                }
                                DB::commit();
                            } catch (\Throwable $th) {
                                DB::rollBack();
                                Notification::make()
                                    ->title('Failed to free storage locations for specimens')
                                    ->body($th->getMessage())
                                    ->danger()
                                    ->persistent()
                                    ->send();

                                $action->halt();

                                return;
                            }
                        }),
                    ExportAction::make('export')
                        ->label('Export')
                        ->color(Color::Indigo)
                        ->exporter(SpecimenExporter::class)
                        ->accessSelectedRecords()
                        ->columnMappingColumns(3)
                        ->modifyQueryUsing(fn ($query, $records) => $query->whereKey($records)),
                ])->visible(fn (): bool => session('currentProject')->members()
                    ->where('user_id', Auth::id())
                    ->count() > 0),

            ]);
    }

    /**
     * Restrict specimens to those whose subject event matches the search term,
     * bypassing the site restriction of SubjectEventScope and SubjectScope (SpecimenScope already limits the rows).
     */
    private static function searchSubjectEvent(Builder $query, string $relation, string $column, string $search): Builder
    {
        return $query->whereIn(
            'specimens.subject_event_id',
            SubjectEvent::withoutGlobalScope(SubjectEventScope::class)
                ->whereHas($relation, fn (Builder $relationQuery): Builder => $relationQuery
                    ->withoutGlobalScope(SubjectScope::class)
                    ->where($column, 'like', "%{$search}%"))
                ->select('subject_event.id')
        );
    }
}
