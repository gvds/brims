<?php

namespace App\Providers;

use App\Enums\SystemRoles;
use App\Filament\Exports\RestoreProjectExportContext;
use App\Filament\Exports\SpecimenExporter;
use App\Http\Responses\LogoutResponse;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use Filament\Actions\Exports\Jobs\CompleteExport;
use Filament\Actions\Exports\Jobs\CreateXlsxFile;
use Filament\Actions\Exports\Jobs\ExportCsv;
use Filament\Actions\Exports\Jobs\PrepareCsvExport;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use LogicException;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[\Override]
    public function register(): void
    {
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([PrepareCsvExport::class, ExportCsv::class, CreateXlsxFile::class, CompleteExport::class] as $jobClass) {
            $this->app->afterResolving($jobClass, function (PrepareCsvExport|ExportCsv|CreateXlsxFile|CompleteExport $job): void {
                $project = Filament::getTenant();

                if (
                    Filament::getCurrentPanel()?->getId() !== 'project'
                    || $job->getExport()->exporter !== SpecimenExporter::class
                ) {
                    return;
                }

                if (! $project instanceof Project) {
                    throw new LogicException('A project is required to queue a specimen export from the project panel.');
                }

                // Filament checks panel access before restoring the tenant, so the session must be restored first.
                array_unshift($job->middleware, new RestoreProjectExportContext($project->getKey()));
            });
        }

        resolve(PermissionRegistrar::class)
            ->setPermissionClass(Permission::class)
            ->setRoleClass(Role::class);

        // Livewire::addPersistentMiddleware([
        //     SetUserTeam::class,
        // ]);

        Gate::before(function ($user): ?bool {
            if (! $user) {
                return null;
            }

            return in_array($user->system_role, [SystemRoles::SuperAdmin]) ? true : null;
            // return null;
        });

        // Remove leading and trailing whitespace from all TextInput components
        TextInput::configureUsing(function (TextInput $component): void {
            $component->trim();
        });
    }
}
