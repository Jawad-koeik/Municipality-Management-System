<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveRequestService
{
    public function submit(
        User $user,
        array $data
    ): LeaveRequest {
        if (! $user->isStaff()) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($user, $data) {
            $employee = Employee::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $employee) {
                throw new AuthorizationException;
            }

            $days = $this->calculateDays(
                $data['start_date'],
                $data['end_date']
            );

            $overlappingLeave = LeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->whereIn('status', ['pending', 'approved'])
                ->whereDate('start_date', '<=', $data['end_date'])
                ->whereDate('end_date', '>=', $data['start_date'])
                ->exists();

            if ($overlappingLeave) {
                throw ValidationException::withMessages([
                    'start_date' => __(
                        'This leave overlaps an existing pending or approved leave request.'
                    ),
                ]);
            }

            return LeaveRequest::create([
                'employee_id' => $employee->id,
                'type' => $data['type'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'days' => $days,
                'reason' => $data['reason'],
            ]);
        });
    }

    public function calculateDays(
        string $startDate,
        string $endDate
    ): int {
        $start = CarbonImmutable::parse(
            $startDate,
            'UTC'
        )->startOfDay();

        $end = CarbonImmutable::parse(
            $endDate,
            'UTC'
        )->startOfDay();

        if ($end->lessThan($start)) {
            throw ValidationException::withMessages([
                'end_date' => __(
                    'End date cannot be before start date.'
                ),
            ]);
        }

        if ($start->year < 1000 || $end->year > 9999) {
            throw ValidationException::withMessages([
                'end_date' => __('Please enter valid leave dates.'),
            ]);
        }

        $days = (int) $start->diffInDays($end) + 1;

        if ($days > 65535) {
            throw ValidationException::withMessages([
                'end_date' => __('The leave duration is too long.'),
            ]);
        }

        return $days;
    }

    public function approve(
        User $user,
        LeaveRequest $leaveRequest,
        ?string $note = null
    ): LeaveRequest {
        return $this->review(
            $user,
            $leaveRequest,
            'approved',
            $note
        );
    }

    public function reject(
        User $user,
        LeaveRequest $leaveRequest,
        ?string $note = null
    ): LeaveRequest {
        return $this->review(
            $user,
            $leaveRequest,
            'rejected',
            $note
        );
    }

    private function review(
        User $user,
        LeaveRequest $leaveRequest,
        string $status,
        ?string $note
    ): LeaveRequest {
        if (! $user->hasRole([
            Role::HR_MANAGER,
            Role::ADMIN,
        ])) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use (
            $user,
            $leaveRequest,
            $status,
            $note
        ) {
            $leave = LeaveRequest::query()
                ->lockForUpdate()
                ->findOrFail($leaveRequest->id);

            $ownsRequest = $leave->employee()
                ->withTrashed()
                ->where('user_id', $user->id)
                ->exists();

            if ($ownsRequest) {
                throw new AuthorizationException(
                    __('You cannot review your own leave request.')
                );
            }

            if ($leave->status !== 'pending') {
                throw new AuthorizationException(
                    __('Only pending leave requests can be reviewed.')
                );
            }

            return $leave->transitionTo(
                $status,
                $user,
                $note
            );
        });
    }

    public function cancel(
        User $user,
        LeaveRequest $leaveRequest
    ): LeaveRequest {
        if (! $user->isStaff()) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use (
            $user,
            $leaveRequest
        ) {
            $leave = LeaveRequest::query()
                ->lockForUpdate()
                ->findOrFail($leaveRequest->id);

            $ownsRequest = $user->employee()
                ->whereKey($leave->employee_id)
                ->exists();

            if (! $ownsRequest) {
                throw new AuthorizationException;
            }

            if ($leave->status !== 'pending') {
                throw new AuthorizationException(
                    __('Only pending leave requests can be cancelled.')
                );
            }

            return $leave->transitionTo(
                'cancelled',
                $user
            );
        });
    }
}
