<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Notifications\StatusChanged;
use App\Services\LeaveRequestService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LeaveRequestServiceTest extends TestCase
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

    private function leaveData(
        string $start = '2027-01-04',
        string $end = '2027-01-06'
    ): array {
        return [
            'type' => 'annual',
            'start_date' => $start,
            'end_date' => $end,
            'reason' => 'Family commitments',
        ];
    }

    public function test_leave_days_are_calculated_correctly(): void
    {
        $service = app(LeaveRequestService::class);

        $this->assertSame(
            3,
            $service->calculateDays('2027-01-04', '2027-01-06')
        );

        $this->assertSame(
            1,
            $service->calculateDays('2027-01-04', '2027-01-04')
        );

        $this->assertSame(
            5,
            $service->calculateDays('2027-01-29', '2027-02-02')
        );
    }

    public function test_end_date_before_start_date_is_refused(): void
    {
        $service = app(LeaveRequestService::class);

        $this->expectException(ValidationException::class);

        $service->calculateDays(
            '2027-01-06',
            '2027-01-04'
        );
    }

    public function test_staff_can_submit_leave(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $service = app(LeaveRequestService::class);

        $leaveRequest = $service->submit(
            $employee->user,
            array_merge($this->leaveData(), [
                'employee_id' => $otherEmployee->id,
                'days' => 99,
                'status' => 'approved',
            ])
        );

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'employee_id' => $employee->id,
            'type' => 'annual',
            'days' => 3,
            'status' => 'pending',
        ]);

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_overlapping_pending_leave_is_refused(): void
    {
        $employee = Employee::factory()->create();
        $service = app(LeaveRequestService::class);

        $service->submit(
            $employee->user,
            $this->leaveData('2027-01-05', '2027-01-09')
        );

        $overlappingDates = [
            ['2027-01-03', '2027-01-05'],
            ['2027-01-07', '2027-01-11'],
            ['2027-01-06', '2027-01-08'],
            ['2027-01-01', '2027-01-15'],
            ['2027-01-05', '2027-01-09'],
        ];

        foreach ($overlappingDates as [$start, $end]) {
            try {
                $service->submit(
                    $employee->user,
                    $this->leaveData($start, $end)
                );

                $this->fail('Overlapping leave was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey(
                    'start_date',
                    $exception->errors()
                );
            }
        }

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_overlapping_approved_leave_is_refused(): void
    {
        Notification::fake();

        $employee = Employee::factory()->create();
        $hr = $this->createUser(Role::HR_MANAGER);

        $service = app(LeaveRequestService::class);

        $leaveRequest = $service->submit(
            $employee->user,
            $this->leaveData('2027-01-05', '2027-01-09')
        );

        $service->approve($hr, $leaveRequest);

        try {
            $service->submit(
                $employee->user,
                $this->leaveData('2027-01-07', '2027-01-10')
            );

            $this->fail('Overlapping leave was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'start_date',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_non_overlapping_leave_is_allowed(): void
    {
        $employee = Employee::factory()->create();
        $service = app(LeaveRequestService::class);

        $service->submit(
            $employee->user,
            $this->leaveData('2027-01-05', '2027-01-09')
        );

        $service->submit(
            $employee->user,
            $this->leaveData('2027-01-10', '2027-01-12')
        );

        $this->assertDatabaseCount('leave_requests', 2);
    }

    public function test_different_employees_can_request_same_dates(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $service = app(LeaveRequestService::class);

        $service->submit(
            $employee->user,
            $this->leaveData()
        );

        $service->submit(
            $otherEmployee->user,
            $this->leaveData()
        );

        $this->assertDatabaseCount('leave_requests', 2);
    }

    public function test_hr_can_approve_leave_and_record_review(): void
    {
        Notification::fake();

        $employee = Employee::factory()->create();
        $hr = $this->createUser(Role::HR_MANAGER);

        $service = app(LeaveRequestService::class);

        $leaveRequest = $service->submit(
            $employee->user,
            $this->leaveData()
        );

        $approved = $service->approve(
            $hr,
            $leaveRequest,
            'Approved by HR.'
        );

        $this->assertSame('approved', $approved->status);

        $this->assertEquals(
            $hr->id,
            $approved->reviewed_by
        );

        $this->assertNotNull($approved->reviewed_at);

        $this->assertTrue(
            $approved->statusHistories()
                ->where('from_status', 'pending')
                ->where('to_status', 'approved')
                ->where('changed_by', $hr->id)
                ->where('note', 'Approved by HR.')
                ->exists()
        );

        Notification::assertSentTo(
            $employee->user,
            StatusChanged::class
        );
    }

    public function test_hr_can_reject_leave(): void
    {
        Notification::fake();

        $employee = Employee::factory()->create();
        $hr = $this->createUser(Role::HR_MANAGER);

        $service = app(LeaveRequestService::class);

        $leaveRequest = $service->submit(
            $employee->user,
            $this->leaveData()
        );

        $rejected = $service->reject(
            $hr,
            $leaveRequest,
            'Staff required.'
        );

        $this->assertSame('rejected', $rejected->status);

        $this->assertEquals(
            $hr->id,
            $rejected->reviewed_by
        );

        $this->assertNotNull($rejected->reviewed_at);

        $service->submit(
            $employee->user,
            $this->leaveData()
        );

        $this->assertDatabaseCount('leave_requests', 2);
    }

    public function test_employee_can_cancel_own_pending_leave(): void
    {
        Notification::fake();

        $employee = Employee::factory()->create();
        $service = app(LeaveRequestService::class);

        $leaveRequest = $service->submit(
            $employee->user,
            $this->leaveData()
        );

        $cancelled = $service->cancel(
            $employee->user,
            $leaveRequest
        );

        $this->assertSame('cancelled', $cancelled->status);

        $this->assertTrue(
            $cancelled->statusHistories()
                ->where('from_status', 'pending')
                ->where('to_status', 'cancelled')
                ->where('changed_by', $employee->user_id)
                ->exists()
        );

        $service->submit(
            $employee->user,
            $this->leaveData()
        );

        $this->assertDatabaseCount('leave_requests', 2);
    }

    public function test_hr_cannot_approve_own_leave(): void
    {
        $hr = $this->createUser(Role::HR_MANAGER);

        Employee::factory()->create([
            'user_id' => $hr->id,
        ]);

        $service = app(LeaveRequestService::class);

        $leaveRequest = $service->submit(
            $hr,
            $this->leaveData()
        );

        $this->expectException(AuthorizationException::class);

        $service->approve($hr, $leaveRequest);
    }

    public function test_staff_cannot_cancel_another_employees_leave(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $service = app(LeaveRequestService::class);

        $leaveRequest = $service->submit(
            $employee->user,
            $this->leaveData()
        );

        $this->expectException(AuthorizationException::class);

        $service->cancel(
            $otherEmployee->user,
            $leaveRequest
        );
    }

    public function test_approved_leave_cannot_be_cancelled(): void
    {
        Notification::fake();

        $employee = Employee::factory()->create();
        $hr = $this->createUser(Role::HR_MANAGER);

        $service = app(LeaveRequestService::class);

        $leaveRequest = $service->submit(
            $employee->user,
            $this->leaveData()
        );

        $service->approve($hr, $leaveRequest);

        $this->expectException(AuthorizationException::class);

        $service->cancel(
            $employee->user,
            $leaveRequest
        );
    }
}
