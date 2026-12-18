<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\Role;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([Role::CITIZEN, Role::FINANCE_OFFICER]);
    }

    /** Also covers downloading the receipt (EP-08). */
    public function view(User $user, Payment $payment): bool
    {
        return $user->hasRole(Role::FINANCE_OFFICER) || $payment->isOwnedBy($user);
    }

    /** Citizens pay their own bills; finance officers record payments. */
    public function create(User $user): bool
    {
        return $user->hasRole([Role::CITIZEN, Role::FINANCE_OFFICER]);
    }

    /** Refunds and manual status changes (TDD 7.2). */
    public function updateStatus(User $user, Payment $payment): bool
    {
        return $user->hasRole(Role::FINANCE_OFFICER);
    }
}
