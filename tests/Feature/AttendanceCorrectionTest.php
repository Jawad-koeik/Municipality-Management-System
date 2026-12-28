<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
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
        string $date = '2026-12-24'
    ): Attendance {
        $employee = Employee::factory()->create();

        return Attendance::create([
            'employee_id' => $employee->id,
            'date' => $date,
            'check_in' => '08:00:00',
            'check_out' => null,
            'hours_worked' => null,
        ]);
    }

    public function test_hr_can_correct_missed_check_out(): void
    {
        $this->withoutVite();

        $hr = $this->createUser(Role::HR_MANAGER);
        $attendance = $this->createAttendance();

        $this->travelTo(
            Carbon::parse('2026-12-25 12:00:00', 'Asia/Beirut')
        );

        $this->actingAs($hr)
            ->get(route('attendance.edit', $attendance))
            ->assertOk();

        $this->patch(
            route('attendance.correct', $attendance),
            ['check_out' => '15:30']
        )->assertRedirect(route('attendance.index'))
            ->assertSessionHasNoErrors();

        $attendance->refresh();

        $this->assertSame(
            '15:30:00',
            $attendance->check_out
        );

        $this->assertSame(
            '7.50',
            $attendance->hours_worked
        );

        $this->assertSame(
            '2026-12-24',
            $attendance->date->format('Y-m-d')
        );

        $this->assertSame(
            '08:00:00',
            $attendance->check_in
        );

        $this->assertDatabaseCount('attendance', 1);

        $this->travelBack();
    }

    public function test_admin_can_correct_missed_check_out(): void
    {
        $admin = $this->createUser(Role::ADMIN);
        $attendance = $this->createAttendance();

        $this->travelTo(
            Carbon::parse('2026-12-25 12:00:00', 'Asia/Beirut')
        );

        $this->actingAs($admin)
            ->patch(
                route('attendance.correct', $attendance),
                ['check_out' => '16:00']
            )
            ->assertRedirect(route('attendance.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            '16:00:00',
            $attendance->fresh()->check_out
        );

        $this->assertSame(
            '8.00',
            $attendance->fresh()->hours_worked
        );

        $this->travelBack();
    }

    public function test_check_out_before_check_in_is_refused(): void
    {
        $hr = $this->createUser(Role::HR_MANAGER);
        $attendance = $this->createAttendance();

        $this->actingAs($hr)
            ->patch(
                route('attendance.correct', $attendance),
                ['check_out' => '07:00']
            )
            ->assertSessionHasErrors();

        $this->assertNull(
            $attendance->fresh()->check_out
        );

        $this->assertNull(
            $attendance->fresh()->hours_worked
        );
    }

    public function test_future_check_out_is_refused(): void
    {
        $hr = $this->createUser(Role::HR_MANAGER);

        $this->travelTo(
            Carbon::parse('2026-12-25 12:00:00', 'Asia/Beirut')
        );

        $attendance = $this->createAttendance('2026-12-25');

        $this->actingAs($hr)
            ->patch(
                route('attendance.correct', $attendance),
                ['check_out' => '15:30']
            )
            ->assertSessionHasErrors();

        $this->assertNull(
            $attendance->fresh()->check_out
        );

        $this->assertNull(
            $attendance->fresh()->hours_worked
        );

        $this->travelBack();
    }

    public function test_completed_attendance_cannot_be_corrected_again(): void
    {
        $hr = $this->createUser(Role::HR_MANAGER);
        $attendance = $this->createAttendance();

        $attendance->update([
            'check_out' => '15:30:00',
            'hours_worked' => '7.50',
        ]);

        $this->actingAs($hr)
            ->patch(
                route('attendance.correct', $attendance),
                ['check_out' => '18:00']
            )
            ->assertSessionHasErrors();

        $this->assertSame(
            '15:30:00',
            $attendance->fresh()->check_out
        );

        $this->assertSame(
            '7.50',
            $attendance->fresh()->hours_worked
        );
    }

    public function test_invalid_check_out_format_is_refused(): void
    {
        $hr = $this->createUser(Role::HR_MANAGER);
        $attendance = $this->createAttendance();

        $this->actingAs($hr)
            ->patch(
                route('attendance.correct', $attendance),
                ['check_out' => 'invalid-time']
            )
            ->assertSessionHasErrors('check_out');

        $this->assertNull(
            $attendance->fresh()->check_out
        );
    }

    public function test_attendance_page_supports_arabic_and_english(): void
    {
        $this->withoutVite();

        $employee = Employee::factory()->create();

        $this->actingAs($employee->user)
            ->withSession(['locale' => 'ar'])
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('الحضور والانصراف');

        $this->withSession(['locale' => 'en'])
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Attendance');
    }
}
