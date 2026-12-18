<?php

namespace App\Policies;

use App\Models\Permit;
use App\Models\Role;
use App\Models\User;

class PermitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Role::CITIZEN, Role::CLERK]);
    }

    public function view(User $user, Permit $permit): bool
    {
        return $user->hasRole(Role::CLERK) || $permit->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return $user->isCitizen() && $user->citizen !== null;
    }

    /** Approve / reject, set issue and expiry dates (BR-03). Never the applicant. */
    public function review(User $user, Permit $permit): bool
    {
        return $user->hasRole(Role::CLERK) && ! $permit->isOwnedBy($user);
    }

    public function renew(User $user, Permit $permit): bool
    {
        return $permit->isOwnedBy($user) && $permit->status === 'approved';
    }

    public function attachDocument(User $user, Permit $permit): bool
    {
        return $this->view($user, $permit);
    }
}
