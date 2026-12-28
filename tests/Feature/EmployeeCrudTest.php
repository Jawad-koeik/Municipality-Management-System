<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeCrudTest extends TestCase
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

    private function employeeData(User $user, int $departmentId): array
    {
        return [
            'user_id' => $user->id,
            'position' => 'Accountant',
            'department_id' => $departmentId,
            'hire_date' => '2024-01-15',
            'salary' => '1200.50',
        ];
    }

    public function test_hr_can_create_employee(): void
    {
        $existing = Employee::factory()->create();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $existing->department_id
        );

        $staff = $this->createUser(
            Role::CLERK,
            $existing->department_id
        );

        $response = $this->actingAs($hr)->post(
            route('employees.store'),
            $this->employeeData($staff, $existing->department_id)
        );

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employees', [
            'user_id' => $staff->id,
            'position' => 'Accountant',
        ]);
    }

    public function test_hr_can_update_employee(): void
    {
        $employee = Employee::factory()->create();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $employee->department_id
        );

        $response = $this->actingAs($hr)->put(
            route('employees.update', $employee),
            [
                'position' => 'Senior Accountant',
                'department_id' => $employee->department_id,
                'hire_date' => '2024-02-01',
                'salary' => '1800.00',
            ]
        );

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('employees.index'));

        $this->assertSame(
            'Senior Accountant',
            $employee->fresh()->position
        );

        $this->assertSame(
            '1800.00',
            $employee->fresh()->salary
        );
    }

    public function test_duplicate_employee_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $employee->department_id
        );

        $response = $this->actingAs($hr)->post(
            route('employees.store'),
            $this->employeeData(
                $employee->user,
                $employee->department_id
            )
        );

        $response->assertSessionHasErrors('user_id');

        $this->assertSame(
            1,
            Employee::withTrashed()
                ->where('user_id', $employee->user_id)
                ->count()
        );
    }

    public function test_citizen_cannot_be_selected(): void
    {
        $employee = Employee::factory()->create();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $employee->department_id
        );

        $citizen = $this->createUser(
            Role::CITIZEN,
            $employee->department_id
        );

        $response = $this->actingAs($hr)->post(
            route('employees.store'),
            $this->employeeData(
                $citizen,
                $employee->department_id
            )
        );

        $response->assertSessionHasErrors('user_id');

        $this->assertDatabaseMissing('employees', [
            'user_id' => $citizen->id,
        ]);
    }

    public function test_hr_can_soft_delete_employee(): void
    {
        $employee = Employee::factory()->create();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $employee->department_id
        );

        $response = $this->actingAs($hr)->delete(
            route('employees.destroy', $employee)
        );

        $response->assertRedirect(route('employees.index'));

        $this->assertSoftDeleted('employees', [
            'id' => $employee->id,
        ]);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
        ]);
    }

    public function test_negative_salary_is_refused(): void
    {
        $employee = Employee::factory()->create();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $employee->department_id
        );

        $staff = $this->createUser(
            Role::CLERK,
            $employee->department_id
        );

        $data = $this->employeeData(
            $staff,
            $employee->department_id
        );

        $data['salary'] = '-500';

        $response = $this->actingAs($hr)->post(
            route('employees.store'),
            $data
        );

        $response->assertSessionHasErrors('salary');

        $this->assertDatabaseMissing('employees', [
            'user_id' => $staff->id,
        ]);
    }
}
