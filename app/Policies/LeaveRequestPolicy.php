<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;

class LeaveRequestPolicy
{
    private function canManage(User $user): bool
    {
        return $user->hasRole([
            Role::HR_MANAGER,
            Role::ADMIN,
        ]);
    }

    private function ownsRequest(
        User $user,
        LeaveRequest $leaveRequest
    ): bool {
        return $user->isStaff()
            && $user->employee()
                ->whereKey($leaveRequest->employee_id)
                ->exists();
    }

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function viewAll(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(
        User $user,
        LeaveRequest $leaveRequest
    ): bool {
        return $this->canManage($user)
            || $this->ownsRequest($user, $leaveRequest);
    }

    public function create(User $user): bool
    {
        return $user->isStaff()
            && $user->employee()->exists();
    }

    public function approve(
        User $user,
        LeaveRequest $leaveRequest
    ): bool {
        return $this->canManage($user)
            && $leaveRequest->status === 'pending'
            && ! $this->ownsRequest($user, $leaveRequest);
    }

    public function reject(
        User $user,
        LeaveRequest $leaveRequest
    ): bool {
        return $this->canManage($user)
            && $leaveRequest->status === 'pending'
            && ! $this->ownsRequest($user, $leaveRequest);
    }

    public function cancel(
        User $user,
        LeaveRequest $leaveRequest
    ): bool {
        return $this->ownsRequest($user, $leaveRequest)
            && $leaveRequest->status === 'pending';
    }
}
