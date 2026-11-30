<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\StudyRoles;
use App\Enums\TeamRoles;
use App\Models\Assay;
use App\Models\Study;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Illuminate\Support\Facades\Route;

use function Filament\Support\original_request;

class AssayPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        if (Filament::getCurrentPanel()->getId() === 'app') {
            return true;
        }

        return Route::current()->getName() === 'filament.app.resources.studies.view';
    }

    public function view(AuthUser $authUser, Assay $assay): bool
    {
        return $this->isAdminOfStudyTeam($authUser, $assay) ||
            $assay->study->members()->where('user_id', $authUser->id)->exists();
    }

    public function create(AuthUser $authUser, ?Study $study = null): bool
    {
        if ($authUser->team_role === TeamRoles::Admin->value) {
            return true;
        }

        $currentStudy = $study ?? original_request()->route('record');
        $studyKey = $currentStudy instanceof Study ? $currentStudy->getKey() : $currentStudy;

        if (! is_int($studyKey) && ! is_string($studyKey)) {
            return false;
        }

        return $authUser->studies()
            ->whereKey($studyKey)
            ->wherePivot('role', StudyRoles::Lead->value)
            ->exists();
    }

    public function update(AuthUser $authUser, Assay $assay): bool
    {
        return $this->isAdminOfStudyTeam($authUser, $assay) ||
            $assay->study->members()->where('user_id', $authUser->id)->where('role', StudyRoles::Lead)->exists();
    }

    public function delete(AuthUser $authUser, Assay $assay): bool
    {
        return $this->isAdminOfStudyTeam($authUser, $assay) ||
            $assay->study->members()->where('user_id', $authUser->id)->where('role', StudyRoles::Lead)->exists();
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    private function isAdminOfStudyTeam(AuthUser $authUser, Assay $assay): bool
    {
        return $authUser->team_role === TeamRoles::Admin->value && $authUser->team_id === $assay->study->team_id;
    }
}
