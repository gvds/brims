<?php

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Enums\SystemRoles;
use App\Filament\Exports\SpecimenExporter;
use App\Models\Arm;
use App\Models\Event;
use App\Models\Project;
use App\Models\Site;
use App\Models\Specimen;
use App\Models\Specimentype;
use App\Models\Subject;
use App\Models\SubjectEvent;
use App\Models\User;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\Jobs\CompleteExport;
use Filament\Actions\Exports\Jobs\PrepareCsvExport;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

it('exports the arm name of the specimen subject event', function (): void {
    actingAs($this->adminuser);

    $project = Project::factory()->create([
        'team_id' => $this->team->id,
        'leader_id' => $this->adminuser->id,
    ]);
    $site = Site::factory()->create(['project_id' => $project->id]);
    $arm = Arm::factory()->create(['project_id' => $project->id, 'arm_num' => 1, 'name' => 'Treatment Arm']);
    $event = Event::factory()->create(['arm_id' => $arm->id]);
    $subject = Subject::factory()->create([
        'subjectID' => 'TEST001',
        'project_id' => $project->id,
        'site_id' => $site->id,
        'user_id' => $this->adminuser->id,
    ]);
    $subjectEvent = SubjectEvent::create([
        'subject_id' => $subject->id,
        'event_id' => $event->id,
        'iteration' => 1,
    ]);
    $specimen = Specimen::factory()->create([
        'subject_event_id' => $subjectEvent->id,
        'specimenType_id' => Specimentype::factory()->create(['project_id' => $project->id])->id,
        'site_id' => $site->id,
        'origin_site_id' => $site->id,
        'project_id' => $project->id,
        'aliquot' => 1,
        'loggedBy_id' => $this->adminuser->id,
        'loggedAt' => now(),
    ]);

    $columnMap = [
        'subjectEvent.event.arm.name' => 'Arm Name',
        'subjectEvent.event.name' => 'Event Name',
    ];
    $exporter = new SpecimenExporter(new Export, $columnMap, []);

    $query = Specimen::query();
    foreach ($exporter->getCachedColumns() as $column) {
        $column->applyEagerLoading($query);
    }

    expect($exporter($query->find($specimen->id)))->toBe(['Treatment Arm', $event->name]);
});

it('processes a project export without a browser session and restores worker context', function (): void {
    actingAs($this->adminuser);
    Storage::fake('exports');

    $project = Project::factory()->create(['team_id' => $this->team->id, 'leader_id' => $this->adminuser->id]);
    $site = Site::factory()->create(['project_id' => $project->id]);
    $otherSite = Site::factory()->create(['project_id' => $project->id]);
    $user = User::factory()->create(['system_role' => SystemRoles::User, 'team_id' => $this->team->id]);
    $role = $project->roles()->create(['name' => 'Member', 'guard_name' => 'web']);
    $project->members()->attach($user->id, ['site_id' => $site->id, 'role_id' => $role->id]);
    $arm = Arm::factory()->create(['project_id' => $project->id, 'arm_num' => 1]);
    $event = Event::factory()->create(['arm_id' => $arm->id]);
    $subject = Subject::factory()->create([
        'subjectID' => 'TEST001',
        'project_id' => $project->id,
        'site_id' => $site->id,
        'user_id' => $this->adminuser->id,
    ]);
    $subjectEvent = SubjectEvent::create(['subject_id' => $subject->id, 'event_id' => $event->id, 'iteration' => 1]);
    $specimen = Specimen::factory()->create([
        'subject_event_id' => $subjectEvent->id,
        'specimenType_id' => Specimentype::factory()->create(['project_id' => $project->id])->id,
        'site_id' => $site->id,
        'origin_site_id' => $site->id,
        'project_id' => $project->id,
        'aliquot' => 1,
        'loggedBy_id' => $this->adminuser->id,
        'loggedAt' => now(),
    ]);
    $otherSpecimen = Specimen::factory()->create([
        'subject_event_id' => $subjectEvent->id,
        'specimenType_id' => $specimen->specimenType_id,
        'site_id' => $otherSite->id,
        'origin_site_id' => $otherSite->id,
        'project_id' => $project->id,
        'aliquot' => 1,
        'loggedBy_id' => $this->adminuser->id,
        'loggedAt' => now(),
    ]);

    actingAs($user);
    session(['currentProject' => $project]);
    Filament::setCurrentPanel('project');
    Filament::setTenant($project);

    $export = Export::query()->create([
        'user_id' => $user->id,
        'exporter' => SpecimenExporter::class,
        'file_disk' => 'exports',
        'file_name' => 'specimens.csv',
        'total_rows' => 2,
    ]);
    $columnMap = ['barcode' => 'Barcode'];
    $prepare = app(PrepareCsvExport::class, [
        'export' => $export,
        'query' => EloquentSerializeFacade::serialize(Specimen::query()),
        'columnMap' => $columnMap,
    ]);
    $completion = app(CompleteExport::class, [
        'export' => $export,
        'columnMap' => $columnMap,
        'formats' => [ExportFormat::Csv],
        'options' => [],
        'authGuard' => 'web',
    ]);
    session()->forget('currentProject');
    setPermissionsTeamId(null);
    Filament::setTenant(null, isQuiet: true);
    Filament::setCurrentPanel(null);
    Auth::forgetGuards();

    $prepare = unserialize(serialize($prepare));
    [$prepare, $batch] = $prepare->withFakeBatch();
    app(Pipeline::class)->send($prepare)->through($prepare->middleware)->then(fn ($job) => $job->handle());
    expect($batch->added)->toHaveCount(1);
    $chunk = unserialize(serialize($batch->added[0]));
    app(Pipeline::class)->send($chunk)->through(array_merge($chunk->middleware(), $chunk->middleware))->then(fn ($job) => $job->handle());
    $completion = unserialize(serialize($completion));
    app(Pipeline::class)->send($completion)->through($completion->middleware)->then(fn ($job) => $job->handle());

    expect(Storage::disk('exports')->get($export->getFileDirectory().'/0000000000000001.csv'))
        ->toContain($specimen->barcode)
        ->not->toContain($otherSpecimen->barcode)
        ->and($export->fresh()->successful_rows)->toBe(1)
        ->and($export->fresh()->completed_at)->not->toBeNull()
        ->and(session()->has('currentProject'))->toBeFalse()
        ->and(getPermissionsTeamId())->toBeNull();
});

it('rejects a project export when the user has lost project access', function (): void {
    actingAs($this->adminuser);
    $project = Project::factory()->create(['team_id' => $this->team->id, 'leader_id' => $this->adminuser->id]);
    $previousProject = Project::factory()->create(['team_id' => $this->team->id, 'leader_id' => $this->adminuser->id]);
    $user = User::factory()->create(['system_role' => SystemRoles::User, 'team_id' => $this->team->id]);
    $export = Export::query()->create([
        'user_id' => $user->id,
        'exporter' => SpecimenExporter::class,
        'file_disk' => 'exports',
        'file_name' => 'specimens.csv',
        'total_rows' => 1,
    ]);

    session(['currentProject' => $project]);
    Filament::setCurrentPanel('project');
    Filament::setTenant($project);
    $job = app(PrepareCsvExport::class, [
        'export' => $export,
        'query' => EloquentSerializeFacade::serialize(Specimen::query()),
        'columnMap' => ['barcode' => 'Barcode'],
    ]);
    session(['currentProject' => $previousProject]);
    setPermissionsTeamId($previousProject->id);
    Filament::setTenant(null, isQuiet: true);
    Filament::setCurrentPanel(null);
    Auth::forgetGuards();

    try {
        app(Pipeline::class)->send($job)->through($job->middleware)->then(fn ($job) => $job->handle());
        $this->fail('The export should be rejected after project access is revoked.');
    } catch (AuthorizationException) {
        expect(session('currentProject')->is($previousProject))->toBeTrue()
            ->and(getPermissionsTeamId())->toBe($previousProject->id)
            ->and(Filament::getTenant())->toBeNull()
            ->and(Auth::user())->toBeNull();
    }
});

it('refuses to queue a project specimen export without a project', function (): void {
    Filament::setCurrentPanel('project');
    Filament::setTenant(null, isQuiet: true);

    $export = new Export(['exporter' => SpecimenExporter::class]);

    expect(fn () => app(PrepareCsvExport::class, [
        'export' => $export,
        'query' => '',
        'columnMap' => ['barcode' => 'Barcode'],
    ]))->toThrow(LogicException::class, 'A project is required');
});
