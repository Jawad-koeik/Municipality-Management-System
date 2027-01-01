<?php

namespace App\Policies;

use App\Models\Bill;
use App\Models\User;

class BillPolicy
{
    /** Finance officer (or admin) sees the full list. */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin()
            || $user->hasRole(['finance_officer', 'citizen']);
    }

    /** Finance officer creates; clerk & citizen cannot. */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->hasRole(['finance_officer']);
    }

    /** A citizen can only see their own bill. */
    public function view(User $user, Bill $bill): bool
    {
        if ($user->isAdmin() || $user->hasRole(['finance_officer'])) {
            return true;
        }

        return $user->hasRole(['citizen'])
            && $user->citizen
            && $user->citizen->id === $bill->citizen_id;
    }

    /** Only unpaid bills can be edited. */
    public function update(User $user, Bill $bill): bool
    {
        return ($user->isAdmin() || $user->hasRole(['finance_officer']))
            && $bill->isUnpaid();
    }

    /** Only unpaid bills can be cancelled — same rule as update. */
    public function cancel(User $user, Bill $bill): bool
    {
        return $this->update($user, $bill);
    }
}
