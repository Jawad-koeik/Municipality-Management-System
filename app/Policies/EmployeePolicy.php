<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;

class EmployeePolicy
{
    private function canManage(User $user): bool
    {
        return $user->hasRole([
            Role::ADMIN,
            Role::HR_MANAGER,
        ]);
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $this->canManage($user);
    }

    public function viewSalary(User $user, Employee $employee): bool
    {
        return $this->canManage($user);
    }
}
