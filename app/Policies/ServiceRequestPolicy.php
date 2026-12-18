<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;

/**
 * Example policy for citizen-owned records. PermitPolicy and PaymentPolicy
 * follow the same shape. Admins pass every check (Gate::before in
 * AppServiceProvider), so the role lists below never need to mention admin.
 *
 * Use in controllers:   $this->authorize('view', $serviceRequest);
 * or on routes:         ->can('view', 'serviceRequest')
 * and for lists:        ServiceRequest::visibleTo($user)->...
 */
class ServiceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Role::CITIZEN, Role::CLERK]);
    }

    public function view(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasRole(Role::CLERK) || $serviceRequest->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return $user->isCitizen() && $user->citizen !== null;
    }

    /** Process a request: move it through its status workflow. */
    public function updateStatus(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasRole(Role::CLERK);
    }

    /** Attach a supporting document. */
    public function attachDocument(User $user, ServiceRequest $serviceRequest): bool
    {
        return $this->view($user, $serviceRequest);
    }
}
