<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\Role;
use App\Models\User;

class AttendancePolicy
{
    private function canManage(User $user): bool
    {
        return $user->hasRole([
            Role::ADMIN,
            Role::HR_MANAGER,
        ]);
    }

    private function canRecordAttendance(User $user): bool
    {
        return $user->isStaff()
            && $user->employee()->exists();
    }

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function viewAll(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $this->canManage($user)
            || (
                $user->isStaff()
                && $user->employee()
                    ->whereKey($attendance->employee_id)
                    ->exists()
            );
    }

    public function checkIn(User $user): bool
    {
        return $this->canRecordAttendance($user);
    }

    public function checkOut(User $user): bool
    {
        return $this->canRecordAttendance($user);
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $this->canManage($user);
    }
}
