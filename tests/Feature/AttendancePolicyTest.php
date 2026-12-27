<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AttendancePolicyTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $slug, int $departmentId): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => Role::LABELS[$slug]]
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'department_id' => $departmentId,
            'status' => 'active',
        ]);
    }

    private function createAttendance(Employee $employee): Attendance
    {
        return Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-12-25',
            'check_in' => '08:00:00',
            'check_out' => '15:30:00',
            'hours_worked' => '7.50',
        ]);
    }

    public function test_staff_can_only_view_own_attendance(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $ownAttendance = $this->createAttendance($employee);
        $otherAttendance = $this->createAttendance($otherEmployee);

        $gate = Gate::forUser($employee->user);

        $this->assertTrue(
            $gate->allows('viewAny', Attendance::class)
        );

        $this->assertTrue(
            $gate->allows('view', $ownAttendance)
        );

        $this->assertFalse(
            $gate->allows('view', $otherAttendance)
        );

        $this->assertFalse(
            $gate->allows('viewAll', Attendance::class)
        );

        $this->assertFalse(
            $gate->allows('update', $ownAttendance)
        );

        $this->assertFalse(
            $gate->allows('update', $otherAttendance)
        );

        $this->assertTrue(
            $gate->allows('checkIn', Attendance::class)
        );

        $this->assertTrue(
            $gate->allows('checkOut', Attendance::class)
        );
    }

    public function test_hr_and_admin_can_manage_attendance(): void
    {
        $employee = Employee::factory()->create();
        $attendance = $this->createAttendance($employee);

        foreach ([Role::ADMIN, Role::HR_MANAGER] as $slug) {

            $user = $this->createUser(
                $slug,
                $employee->department_id
            );

            $gate = Gate::forUser($user);

            $this->assertTrue(
                $gate->allows('viewAny', Attendance::class)
            );

            $this->assertTrue(
                $gate->allows('viewAll', Attendance::class)
            );

            $this->assertTrue(
                $gate->allows('view', $attendance)
            );

            $this->assertTrue(
                $gate->allows('update', $attendance)
            );
        }
    }

    public function test_citizen_cannot_access_attendance(): void
    {
        $employee = Employee::factory()->create();
        $attendance = $this->createAttendance($employee);

        $citizen = $this->createUser(
            Role::CITIZEN,
            $employee->department_id
        );

        $gate = Gate::forUser($citizen);

        $this->assertFalse(
            $gate->allows('viewAny', Attendance::class)
        );

        $this->assertFalse(
            $gate->allows('view', $attendance)
        );

        $this->assertFalse(
            $gate->allows('checkIn', Attendance::class)
        );

        $this->assertFalse(
            $gate->allows('checkOut', Attendance::class)
        );

        $this->assertFalse(
            $gate->allows('update', $attendance)
        );
    }

    public function test_staff_without_employee_record_cannot_check_in_or_out(): void
    {
        $employee = Employee::factory()->create();

        $staff = $this->createUser(
            Role::CLERK,
            $employee->department_id
        );

        $gate = Gate::forUser($staff);

        $this->assertFalse(
            $gate->allows('checkIn', Attendance::class)
        );

        $this->assertFalse(
            $gate->allows('checkOut', Attendance::class)
        );
    }
}
