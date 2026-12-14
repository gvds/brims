<?php

namespace App\Policies;

use App\Enums\SystemRoles;
use App\Models\PhysicalUnit;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PhysicalUnitPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PhysicalUnit $physicalUnit): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->system_role, [SystemRoles::SuperAdmin, SystemRoles::SysAdmin, SystemRoles::CryoAdmin]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, PhysicalUnit $physicalUnit): bool
    {
        return in_array($user->system_role, [SystemRoles::SuperAdmin, SystemRoles::SysAdmin]) || ($user->system_role === SystemRoles::CryoAdmin && $physicalUnit->administrator()->is($user));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PhysicalUnit $physicalUnit): bool
    {
        return in_array($user->system_role, [SystemRoles::SuperAdmin, SystemRoles::SysAdmin]) || ($user->system_role === SystemRoles::CryoAdmin && $physicalUnit->administrator()->is($user));
    }
}
