<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === 'active' && $user->isStaff();
    }

    public function view(User $user, Task $task): bool
    {
        return $this->create($user) || $this->updateStatus($user, $task);
    }

    public function create(User $user): bool
    {
        return $user->status === 'active' && $user->hasRole([Role::URBAN_PLANNER, Role::ADMIN]);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->create($user);
    }

    public function updateStatus(User $user, Task $task): bool
    {
        return $this->viewAny($user) && $task->assignee_id === $user->id;
    }
}
