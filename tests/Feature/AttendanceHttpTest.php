<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceHttpTest extends TestCase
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

    private function createAttendance(
        Employee $employee,
        string $date
    ): Attendance {
        return Attendance::create([
            'employee_id' => $employee->id,
            'date' => $date,
            'check_in' => '08:00:00',
            'check_out' => null,
            'hours_worked' => null,
        ]);
    }

    public function test_staff_can_check_in_and_out_using_server_time(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $this->actingAs($employee->user);

        $this->travelTo(
            Carbon::parse('2026-12-25 08:00:00', 'Asia/Beirut')
        );

        $this->post(route('attendance.check-in'), [
            'employee_id' => $otherEmployee->id,
            'date' => '2026-12-24',
            'check_in' => '05:00:00',
        ])->assertRedirect(route('attendance.index'))
            ->assertSessionHasNoErrors();

        $attendance = Attendance::sole();

        $this->assertEquals(
            $employee->id,
            $attendance->employee_id
        );

        $this->assertEquals(
            '2026-12-25',
            $attendance->date->format('Y-m-d')
        );

        $this->assertEquals(
            '08:00:00',
            $attendance->check_in
        );

        $this->travelTo(
            Carbon::parse('2026-12-25 15:30:00', 'Asia/Beirut')
        );

        $this->post(route('attendance.check-out'), [
            'employee_id' => $otherEmployee->id,
            'check_out' => '23:00:00',
            'hours_worked' => 15,
        ])->assertRedirect(route('attendance.index'))
            ->assertSessionHasNoErrors();

        $attendance->refresh();

        $this->assertEquals(
            '15:30:00',
            $attendance->check_out
        );

        $this->assertSame(
            '7.50',
            $attendance->hours_worked
        );

        $this->assertDatabaseCount('attendance', 1);

        $this->travelBack();
    }

    public function test_double_check_in_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $this->actingAs($employee->user);

        $this->travelTo(
            Carbon::parse('2026-12-25 08:00:00', 'Asia/Beirut')
        );

        $this->post(route('attendance.check-in'))
            ->assertSessionHasNoErrors();

        $this->travelTo(
            Carbon::parse('2026-12-25 09:00:00', 'Asia/Beirut')
        );

        $this->from(route('attendance.index'))
            ->post(route('attendance.check-in'))
            ->assertSessionHasErrors('attendance');

        $this->assertDatabaseCount('attendance', 1);

        $this->assertEquals(
            '08:00:00',
            Attendance::sole()->check_in
        );

        $this->travelBack();
    }

    public function test_check_out_without_check_in_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $this->actingAs($employee->user)
            ->from(route('attendance.index'))
            ->post(route('attendance.check-out'))
            ->assertSessionHasErrors('attendance');

        $this->assertDatabaseCount('attendance', 0);
    }

    public function test_staff_cannot_see_or_edit_another_attendance(): void
    {
        $this->withoutVite();

        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $ownAttendance = $this->createAttendance(
            $employee,
            '2026-12-24'
        );

        $otherAttendance = $this->createAttendance(
            $otherEmployee,
            '2026-12-24'
        );

        $this->actingAs($employee->user)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertViewHas(
                'attendanceRecords',
                fn ($records) => $records->total() === 1
                    && $records->first()->id === $ownAttendance->id
            );

        $this->get(route('attendance.edit', $otherAttendance))
            ->assertForbidden();

        $this->patch(
            route('attendance.correct', $otherAttendance),
            ['check_out' => '15:30']
        )->assertForbidden();

        $this->patch(
            route('attendance.correct', $ownAttendance),
            ['check_out' => '15:30']
        )->assertForbidden();

        $this->assertNull(
            $otherAttendance->fresh()->check_out
        );

        $this->assertNull(
            $ownAttendance->fresh()->check_out
        );
    }

    public function test_hr_can_filter_by_employee_and_date(): void
    {
        $this->withoutVite();

        $hr = $this->createUser(Role::HR_MANAGER);

        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $expectedAttendance = $this->createAttendance(
            $employee,
            '2026-12-24'
        );

        $this->createAttendance(
            $employee,
            '2026-12-23'
        );

        $this->createAttendance(
            $otherEmployee,
            '2026-12-24'
        );

        $this->actingAs($hr)
            ->get(route('attendance.index', [
                'employee_id' => $employee->id,
                'date' => '2026-12-24',
            ]))
            ->assertOk()
            ->assertViewHas(
                'attendanceRecords',
                fn ($records) => $records->total() === 1
                    && $records->first()->id === $expectedAttendance->id
            );
    }

    public function test_citizen_cannot_access_attendance(): void
    {
        $citizen = $this->createUser(Role::CITIZEN);

        $this->actingAs($citizen);

        $this->get(route('attendance.index'))
            ->assertForbidden();

        $this->post(route('attendance.check-in'))
            ->assertForbidden();

        $this->post(route('attendance.check-out'))
            ->assertForbidden();
    }
}
