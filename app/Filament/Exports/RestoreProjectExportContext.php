<?php

namespace App\Filament\Exports;

use App\Models\Project;
use Closure;

class RestoreProjectExportContext
{
    public function __construct(private int|string $projectId) {}

    public function handle(object $job, Closure $next): mixed
    {
        $previousProject = session()->get('currentProject');
        $hadProject = session()->has('currentProject');
        $previousTeamId = getPermissionsTeamId();

        try {
            session()->put('currentProject', Project::withoutGlobalScopes()->findOrFail($this->projectId));
            setPermissionsTeamId($this->projectId);

            return $next($job);
        } finally {
            if ($hadProject) {
                session()->put('currentProject', $previousProject);
            } else {
                session()->forget('currentProject');
            }

            setPermissionsTeamId($previousTeamId);
        }
    }
}
