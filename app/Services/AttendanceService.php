<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function checkIn(User $user): Attendance
    {
        return DB::transaction(function () use ($user) {

            $employee = $this->lockEmployee($user);

            $now = now('Asia/Beirut');

            $attendance = Attendance::where('employee_id', $employee->id)
                ->whereDate('date', $now->toDateString())
                ->lockForUpdate()
                ->first();

            if ($attendance) {
                throw ValidationException::withMessages([
                    'attendance' => __('You have already checked in today.'),
                ]);
            }

            return Attendance::create([
                'employee_id' => $employee->id,
                'date' => $now->toDateString(),
                'check_in' => $now->format('H:i:s'),
                'check_out' => null,
                'hours_worked' => null,
            ]);
        });
    }

    public function checkOut(User $user): Attendance
    {
        return DB::transaction(function () use ($user) {

            $employee = $this->lockEmployee($user);

            $now = now('Asia/Beirut');

            $attendance = Attendance::where('employee_id', $employee->id)
                ->whereDate('date', $now->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $attendance || ! $attendance->check_in) {
                throw ValidationException::withMessages([
                    'attendance' => __('You must check in before checking out.'),
                ]);
            }

            if ($attendance->check_out) {
                throw ValidationException::withMessages([
                    'attendance' => __('You have already checked out today.'),
                ]);
            }

            $checkOut = $now->format('H:i:s');

            $attendance->update([
                'check_out' => $checkOut,
                'hours_worked' => $this->calculateHours(
                    $attendance->date->toDateString(),
                    $attendance->check_in,
                    $checkOut
                ),
            ]);

            return $attendance;
        });
    }

    public function correctCheckOut(
        User $user,
        Attendance $attendance,
        string $checkOut
    ): Attendance {
        if (! $user->hasRole([Role::ADMIN, Role::HR_MANAGER])) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($attendance, $checkOut) {

            $record = Attendance::query()
                ->lockForUpdate()
                ->findOrFail($attendance->id);

            if (! $record->check_in) {
                throw ValidationException::withMessages([
                    'attendance' => __('Cannot correct attendance without a check-in.'),
                ]);
            }

            if ($record->check_out) {
                throw ValidationException::withMessages([
                    'attendance' => __('This attendance already has a check-out time.'),
                ]);
            }

            $date = $record->date->toDateString();

            $correctedTime = CarbonImmutable::parse(
                $date.' '.$checkOut,
                'Asia/Beirut'
            );

            if ($correctedTime->greaterThan(now('Asia/Beirut'))) {
                throw ValidationException::withMessages([
                    'attendance' => __('Check-out time cannot be in the future.'),
                ]);
            }

            $formattedTime = $correctedTime->format('H:i:s');

            $record->update([
                'check_out' => $formattedTime,
                'hours_worked' => $this->calculateHours(
                    $date,
                    $record->check_in,
                    $formattedTime
                ),
            ]);

            return $record;
        });
    }

    private function lockEmployee(User $user): Employee
    {
        if (! $user->isStaff()) {
            throw new AuthorizationException;
        }

        $employee = Employee::where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (! $employee) {
            throw ValidationException::withMessages([
                'attendance' => __('You do not have an employee record.'),
            ]);
        }

        return $employee;
    }

    public function calculateHours(
        string $date,
        string $checkIn,
        string $checkOut
    ): string {
        $start = CarbonImmutable::parse(
            $date.' '.$checkIn,
            'Asia/Beirut'
        );

        $end = CarbonImmutable::parse(
            $date.' '.$checkOut,
            'Asia/Beirut'
        );

        if ($end->lessThan($start)) {
            throw ValidationException::withMessages([
                'attendance' => __('Check-out time cannot be before check-in time.'),
            ]);
        }

        $seconds = $start->diffInSeconds($end);

        return number_format(
            $seconds / 3600,
            2,
            '.',
            ''
        );
    }
}
