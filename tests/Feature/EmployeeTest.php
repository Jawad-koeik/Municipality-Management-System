<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_factory_creates_valid_employee(): void
    {
        $employee = Employee::factory()->create();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'user_id' => $employee->user_id,
        ]);

        $this->assertTrue($employee->user->isStaff());

        $this->assertEquals(
            $employee->department_id,
            $employee->user->department_id
        );
    }

    public function test_only_hr_and_admin_can_manage_employees(): void
    {
        $employee = Employee::factory()->create();

        $roles = [
            Role::ADMIN => true,
            Role::HR_MANAGER => true,
            Role::FINANCE_OFFICER => false,
            Role::URBAN_PLANNER => false,
            Role::CLERK => false,
            Role::CITIZEN => false,
        ];

        foreach ($roles as $slug => $expected) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => Role::LABELS[$slug]]
            );

            $user = User::factory()->create([
                'role_id' => $role->id,
                'department_id' => $employee->department_id,
                'status' => 'active',
            ]);

            $gate = Gate::forUser($user);

            $this->assertSame(
                $expected,
                $gate->allows('viewAny', Employee::class)
            );

            $this->assertSame(
                $expected,
                $gate->allows('create', Employee::class)
            );

            foreach (['view', 'update', 'delete', 'viewSalary'] as $action) {
                $this->assertSame(
                    $expected,
                    $gate->allows($action, $employee)
                );
            }
        }
    }
}
