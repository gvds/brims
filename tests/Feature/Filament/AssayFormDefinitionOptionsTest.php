<?php

use App\Filament\App\Resources\Studies\Pages\ViewStudy;
use App\Filament\App\Resources\Studies\RelationManagers\AssaysRelationManager;
use App\Models\AssayDefinition;
use App\Models\Study;
use App\Models\Team;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;

use function Pest\Livewire\livewire;

it('limits assay definition options to the study team', function (): void {
    $this->actingAs($this->adminuser);

    $study = Study::factory()->create(['team_id' => $this->team->id, 'locked' => false]);
    $ownDefinition = AssayDefinition::factory()->create(['team_id' => $this->team->id, 'user_id' => $this->adminuser->id]);
    $otherDefinition = AssayDefinition::factory()->create([
        'team_id' => Team::factory()->create()->id,
        'user_id' => $this->adminuser->id,
    ]);

    livewire(AssaysRelationManager::class, [
        'ownerRecord' => $study,
        'pageClass' => ViewStudy::class,
    ])
        ->mountAction(TestAction::make('create')->table())
        ->assertSchemaComponentExists('assaydefinition_id', checkComponentUsing: function (Select $select) use ($ownDefinition, $otherDefinition): bool {
            $options = $select->getSearchResults('');

            return array_key_exists($ownDefinition->id, $options) && ! array_key_exists($otherDefinition->id, $options);
        });
});
