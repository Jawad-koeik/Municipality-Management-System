<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\LeaveRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LeaveRequestHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Notification::fake();
    }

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

    private function createLeave(
        Employee $employee
    ): LeaveRequest {
        return app(LeaveRequestService::class)->submit(
            $employee->user,
            $this->leaveData()
        );
    }

    public function test_staff_can_request_leave(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $this->actingAs($employee->user)
            ->get(route('leave-requests.create'))
            ->assertOk();

        $response = $this->post(
            route('leave-requests.store'),
            array_merge($this->leaveData(), [
                'employee_id' => $otherEmployee->id,
                'days' => 99,
                'status' => 'approved',
            ])
        );

        $leaveRequest = LeaveRequest::sole();

        $response
            ->assertRedirect(
                route('leave-requests.show', $leaveRequest)
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'employee_id' => $employee->id,
            'days' => 3,
            'status' => 'pending',
        ]);

        $this->get(route('leave-requests.show', $leaveRequest))
            ->assertOk()
            ->assertViewHas('canReview', false)
            ->assertViewHas('canCancel', true);
    }

    public function test_invalid_date_order_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $this->actingAs($employee->user)
            ->from(route('leave-requests.create'))
            ->post(
                route('leave-requests.store'),
                $this->leaveData('2027-01-06', '2027-01-04')
            )
            ->assertRedirect(route('leave-requests.create'))
            ->assertSessionHasErrors('end_date');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_overlapping_leave_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $this->createLeave($employee);

        $this->actingAs($employee->user)
            ->from(route('leave-requests.create'))
            ->post(
                route('leave-requests.store'),
                $this->leaveData('2027-01-06', '2027-01-09')
            )
            ->assertRedirect(route('leave-requests.create'))
            ->assertSessionHasErrors('start_date');

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_hr_can_approve_leave(): void
    {
        $employee = Employee::factory()->create();
        $leaveRequest = $this->createLeave($employee);

        $hr = $this->createUser(Role::HR_MANAGER);

        $this->actingAs($hr)
            ->get(route('leave-requests.show', $leaveRequest))
            ->assertOk()
            ->assertViewHas('canReview', true);

        $this->patch(
            route('leave-requests.approve', $leaveRequest),
            ['note' => 'Approved for testing.']
        )
            ->assertRedirect(
                route('leave-requests.show', $leaveRequest)
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'approved',
            'reviewed_by' => $hr->id,
        ]);

        $this->assertNotNull(
            $leaveRequest->fresh()->reviewed_at
        );
    }

    public function test_hr_can_reject_leave(): void
    {
        $employee = Employee::factory()->create();
        $leaveRequest = $this->createLeave($employee);

        $hr = $this->createUser(Role::HR_MANAGER);

        $this->actingAs($hr)
            ->patch(
                route('leave-requests.reject', $leaveRequest),
                ['note' => 'Staff required.']
            )
            ->assertRedirect(
                route('leave-requests.show', $leaveRequest)
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'rejected',
            'reviewed_by' => $hr->id,
        ]);
    }

    public function test_staff_can_cancel_own_pending_leave(): void
    {
        $employee = Employee::factory()->create();
        $leaveRequest = $this->createLeave($employee);

        $this->actingAs($employee->user)
            ->patch(
                route('leave-requests.cancel', $leaveRequest)
            )
            ->assertRedirect(
                route('leave-requests.show', $leaveRequest)
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'cancelled',
        ]);

        $this->get(route('leave-requests.show', $leaveRequest))
            ->assertOk()
            ->assertViewHas('canCancel', false);
    }

    public function test_hr_approving_own_leave_gets_403(): void
    {
        $hr = $this->createUser(Role::HR_MANAGER);

        $employee = Employee::factory()->create([
            'user_id' => $hr->id,
        ]);

        $leaveRequest = $this->createLeave($employee);

        $this->actingAs($hr)
            ->get(route('leave-requests.show', $leaveRequest))
            ->assertOk()
            ->assertViewHas('canReview', false);

        $this->patch(
            route('leave-requests.approve', $leaveRequest)
        )->assertForbidden();

        $this->patch(
            route('leave-requests.reject', $leaveRequest)
        )->assertForbidden();

        $this->assertSame(
            'pending',
            $leaveRequest->fresh()->status
        );
    }

    public function test_admin_can_approve_hr_leave(): void
    {
        $hr = $this->createUser(Role::HR_MANAGER);
        $admin = $this->createUser(Role::ADMIN);

        $employee = Employee::factory()->create([
            'user_id' => $hr->id,
        ]);

        $leaveRequest = $this->createLeave($employee);

        $this->actingAs($admin)
            ->get(route('leave-requests.show', $leaveRequest))
            ->assertOk()
            ->assertViewHas('canReview', true);

        $this->patch(
            route('leave-requests.approve', $leaveRequest)
        )
            ->assertRedirect(
                route('leave-requests.show', $leaveRequest)
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);
    }

    public function test_staff_cannot_see_or_modify_other_employees_leave(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $ownLeave = $this->createLeave($employee);
        $otherLeave = $this->createLeave($otherEmployee);

        $this->actingAs($employee->user)
            ->get(route('leave-requests.index'))
            ->assertOk()
            ->assertViewHas(
                'leaveRequests',
                fn ($records) => $records->total() === 1
                    && $records->first()->id === $ownLeave->id
            );

        $this->get(
            route('leave-requests.show', $otherLeave)
        )->assertForbidden();

        $this->patch(
            route('leave-requests.approve', $otherLeave)
        )->assertForbidden();

        $this->patch(
            route('leave-requests.reject', $otherLeave)
        )->assertForbidden();

        $this->patch(
            route('leave-requests.cancel', $otherLeave)
        )->assertForbidden();

        $this->assertSame(
            'pending',
            $otherLeave->fresh()->status
        );
    }

    public function test_hr_can_see_all_leave_requests(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $this->createLeave($employee);
        $this->createLeave($otherEmployee);

        $hr = $this->createUser(Role::HR_MANAGER);

        $this->actingAs($hr)
            ->get(route('leave-requests.index'))
            ->assertOk()
            ->assertViewHas('canViewAll', true)
            ->assertViewHas(
                'leaveRequests',
                fn ($records) => $records->total() === 2
            );
    }

    public function test_staff_without_employee_record_cannot_submit_leave(): void
    {
        foreach ([Role::CLERK, Role::ADMIN] as $role) {
            $user = $this->createUser($role);

            $this->actingAs($user)
                ->get(route('leave-requests.create'))
                ->assertForbidden();

            $this->post(
                route('leave-requests.store'),
                $this->leaveData()
            )->assertForbidden();
        }

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_citizen_cannot_access_leave_routes(): void
    {
        $citizen = $this->createUser(Role::CITIZEN);

        $employee = Employee::factory()->create();
        $leaveRequest = $this->createLeave($employee);

        $this->actingAs($citizen);

        $this->get(
            route('leave-requests.index')
        )->assertForbidden();

        $this->get(
            route('leave-requests.create')
        )->assertForbidden();

        $this->post(
            route('leave-requests.store'),
            $this->leaveData()
        )->assertForbidden();

        $this->get(
            route('leave-requests.show', $leaveRequest)
        )->assertForbidden();

        $this->patch(
            route('leave-requests.approve', $leaveRequest)
        )->assertForbidden();

        $this->patch(
            route('leave-requests.reject', $leaveRequest)
        )->assertForbidden();

        $this->patch(
            route('leave-requests.cancel', $leaveRequest)
        )->assertForbidden();
    }

    public function test_leave_pages_support_arabic_and_english(): void
    {
        $employee = Employee::factory()->create();

        $this->actingAs($employee->user)
            ->withSession(['locale' => 'ar'])
            ->get(route('leave-requests.index'))
            ->assertOk()
            ->assertSee('طلبات إجازاتي');

        $this->withSession(['locale' => 'en'])
            ->get(route('leave-requests.index'))
            ->assertOk()
            ->assertSee('My Leave Requests');
    }

    public function test_arabic_date_validation_message(): void
    {
        $employee = Employee::factory()->create();

        $this->actingAs($employee->user)
            ->withSession(['locale' => 'ar'])
            ->from(route('leave-requests.create'))
            ->post(
                route('leave-requests.store'),
                $this->leaveData('2027-01-06', '2027-01-04')
            )
            ->assertSessionHasErrors([
                'end_date' => 'لا يمكن أن يكون تاريخ النهاية قبل تاريخ البداية.',
            ]);
    }
}
