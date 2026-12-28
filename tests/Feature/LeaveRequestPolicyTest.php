<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use App\Policies\LeaveRequestPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LeaveRequestPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $roleSlug): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => Role::LABELS[$roleSlug]]
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }

    private function createLeaveRequest(
        Employee $employee
    ): LeaveRequest {
        return LeaveRequest::create([
            'employee_id' => $employee->id,
            'type' => 'annual',
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-06',
            'days' => 3,
            'reason' => 'Family commitments',
        ]);
    }

    public function test_staff_can_only_view_their_own_leave(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $ownLeave = $this->createLeaveRequest($employee);
        $otherLeave = $this->createLeaveRequest($otherEmployee);

        $policy = new LeaveRequestPolicy;

        $this->assertTrue(
            $policy->viewAny($employee->user)
        );

        $this->assertTrue(
            $policy->create($employee->user)
        );

        $this->assertFalse(
            $policy->viewAll($employee->user)
        );

        $this->assertTrue(
            $policy->view($employee->user, $ownLeave)
        );

        $this->assertFalse(
            $policy->view($employee->user, $otherLeave)
        );

        $this->assertFalse(
            $policy->approve($employee->user, $otherLeave)
        );

        $this->assertFalse(
            $policy->reject($employee->user, $otherLeave)
        );
    }

    public function test_hr_and_admin_can_review_another_employees_leave(): void
    {
        $employee = Employee::factory()->create();
        $leaveRequest = $this->createLeaveRequest($employee);

        $hr = $this->createUser(Role::HR_MANAGER);
        $admin = $this->createUser(Role::ADMIN);

        $policy = new LeaveRequestPolicy;

        foreach ([$hr, $admin] as $reviewer) {
            $this->assertTrue(
                $policy->viewAll($reviewer)
            );

            $this->assertTrue(
                $policy->view($reviewer, $leaveRequest)
            );

            $this->assertTrue(
                $policy->approve($reviewer, $leaveRequest)
            );

            $this->assertTrue(
                $policy->reject($reviewer, $leaveRequest)
            );

            $this->assertFalse(
                $policy->cancel($reviewer, $leaveRequest)
            );
        }
    }

    public function test_hr_cannot_review_their_own_leave(): void
    {
        $hr = $this->createUser(Role::HR_MANAGER);
        $admin = $this->createUser(Role::ADMIN);

        $employee = Employee::factory()->create([
            'user_id' => $hr->id,
        ]);

        $leaveRequest = $this->createLeaveRequest($employee);

        $policy = new LeaveRequestPolicy;

        $this->assertTrue(
            $policy->create($hr)
        );

        $this->assertTrue(
            $policy->view($hr, $leaveRequest)
        );

        $this->assertFalse(
            $policy->approve($hr, $leaveRequest)
        );

        $this->assertFalse(
            $policy->reject($hr, $leaveRequest)
        );

        $this->assertTrue(
            $policy->approve($admin, $leaveRequest)
        );

        $this->assertTrue(
            $policy->cancel($hr, $leaveRequest)
        );
    }

    public function test_staff_can_only_cancel_their_own_pending_leave(): void
    {
        Notification::fake();

        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $ownLeave = $this->createLeaveRequest($employee);
        $otherLeave = $this->createLeaveRequest($otherEmployee);

        $hr = $this->createUser(Role::HR_MANAGER);

        $policy = new LeaveRequestPolicy;

        $this->assertTrue(
            $policy->cancel($employee->user, $ownLeave)
        );

        $this->assertFalse(
            $policy->cancel($employee->user, $otherLeave)
        );

        $ownLeave->transitionTo('approved', $hr);

        $this->assertFalse(
            $policy->cancel($employee->user, $ownLeave)
        );

        $this->assertFalse(
            $policy->approve($hr, $ownLeave)
        );

        $this->assertFalse(
            $policy->reject($hr, $ownLeave)
        );
    }

    public function test_citizen_cannot_access_leave_requests(): void
    {
        $citizen = $this->createUser(Role::CITIZEN);

        $employee = Employee::factory()->create();
        $leaveRequest = $this->createLeaveRequest($employee);

        $policy = new LeaveRequestPolicy;

        $this->assertFalse($policy->viewAny($citizen));
        $this->assertFalse($policy->viewAll($citizen));
        $this->assertFalse($policy->create($citizen));

        $this->assertFalse(
            $policy->view($citizen, $leaveRequest)
        );

        $this->assertFalse(
            $policy->approve($citizen, $leaveRequest)
        );

        $this->assertFalse(
            $policy->reject($citizen, $leaveRequest)
        );

        $this->assertFalse(
            $policy->cancel($citizen, $leaveRequest)
        );
    }

    public function test_staff_without_employee_record_cannot_request_leave(): void
    {
        $staff = $this->createUser(Role::CLERK);

        $policy = new LeaveRequestPolicy;

        $this->assertTrue(
            $policy->viewAny($staff)
        );

        $this->assertFalse(
            $policy->create($staff)
        );
    }
}
