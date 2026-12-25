<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AttendanceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_working_hours_are_calculated_correctly(): void
    {
        $employee = Employee::factory()->create();

        $service = app(AttendanceService::class);

        $this->travelTo(
            Carbon::parse('2026-12-25 08:00:00', 'Asia/Beirut')
        );

        $attendance = $service->checkIn($employee->user);

        $this->assertSame('08:00:00', $attendance->check_in);
        $this->assertNull($attendance->check_out);

        $this->travelTo(
            Carbon::parse('2026-12-25 15:30:00', 'Asia/Beirut')
        );

        $attendance = $service->checkOut($employee->user);

        $this->assertSame('15:30:00', $attendance->check_out);
        $this->assertSame('7.50', $attendance->hours_worked);

        $this->assertDatabaseCount('attendance', 1);
    }

    public function test_double_check_in_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $service = app(AttendanceService::class);

        $this->travelTo(
            Carbon::parse('2026-12-25 08:00:00', 'Asia/Beirut')
        );

        $attendance = $service->checkIn($employee->user);

        $this->travelTo(
            Carbon::parse('2026-12-25 09:00:00', 'Asia/Beirut')
        );

        try {
            $service->checkIn($employee->user);

            $this->fail('Duplicate check-in was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'attendance',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('attendance', 1);

        $this->assertSame(
            '08:00:00',
            $attendance->fresh()->check_in
        );
    }

    public function test_check_out_without_check_in_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $service = app(AttendanceService::class);

        try {
            $service->checkOut($employee->user);

            $this->fail('Check-out without check-in was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'attendance',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('attendance', 0);
    }

    public function test_double_check_out_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $service = app(AttendanceService::class);

        $this->travelTo(
            Carbon::parse('2026-12-25 08:00:00', 'Asia/Beirut')
        );

        $attendance = $service->checkIn($employee->user);

        $this->travelTo(
            Carbon::parse('2026-12-25 15:30:00', 'Asia/Beirut')
        );

        $service->checkOut($employee->user);

        $this->travelTo(
            Carbon::parse('2026-12-25 17:00:00', 'Asia/Beirut')
        );

        try {
            $service->checkOut($employee->user);

            $this->fail('Duplicate check-out was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'attendance',
                $exception->errors()
            );
        }

        $this->assertSame(
            '15:30:00',
            $attendance->fresh()->check_out
        );

        $this->assertSame(
            '7.50',
            $attendance->fresh()->hours_worked
        );
    }

    public function test_employee_can_check_in_on_another_day(): void
    {
        $employee = Employee::factory()->create();

        $service = app(AttendanceService::class);

        $this->travelTo(
            Carbon::parse('2026-12-25 08:00:00', 'Asia/Beirut')
        );

        $first = $service->checkIn($employee->user);

        $this->travelTo(
            Carbon::parse('2026-12-26 08:00:00', 'Asia/Beirut')
        );

        $second = $service->checkIn($employee->user);

        $this->assertNotSame($first->id, $second->id);

        $this->assertDatabaseCount('attendance', 2);
    }

    public function test_working_hours_are_rounded_correctly(): void
    {
        $service = app(AttendanceService::class);

        $this->assertSame(
            '0.33',
            $service->calculateHours(
                '2026-12-25',
                '08:00:00',
                '08:20:00'
            )
        );
    }
}
