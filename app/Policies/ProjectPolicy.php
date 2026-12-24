
<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Urban Planners can view projects.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::URBAN_PLANNER);
    }

    public function view(User $user, Project $project): bool
    {
        return $user->hasRole(Role::URBAN_PLANNER);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::URBAN_PLANNER);
    }

    public function update(User $user, Project $project): bool
    {
        return $user->hasRole(Role::URBAN_PLANNER);
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->hasRole(Role::URBAN_PLANNER);
    }
}
