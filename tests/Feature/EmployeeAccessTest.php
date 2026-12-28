<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeAccessTest extends TestCase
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

    public function test_hr_and_admin_can_access_employee_pages(): void
    {
        $this->withoutVite();

        $employee = Employee::factory()->create();

        foreach ([Role::ADMIN, Role::HR_MANAGER] as $slug) {

            $user = $this->createUser(
                $slug,
                $employee->department_id
            );

            $this->actingAs($user)
                ->get(route('employees.index'))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('employees.create'))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('employees.show', $employee))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('employees.edit', $employee))
                ->assertOk();
        }
    }

    public function test_other_roles_receive_403(): void
    {
        $employee = Employee::factory()->create();

        $roles = [
            Role::FINANCE_OFFICER,
            Role::URBAN_PLANNER,
            Role::CLERK,
            Role::CITIZEN,
        ];

        foreach ($roles as $slug) {

            $user = $this->createUser(
                $slug,
                $employee->department_id
            );

            $this->actingAs($user)
                ->get(route('employees.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('employees.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('employees.store'), [])
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('employees.show', $employee))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('employees.edit', $employee))
                ->assertForbidden();

            $this->actingAs($user)
                ->put(route('employees.update', $employee), [])
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('employees.destroy', $employee))
                ->assertForbidden();
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('employees.index'))
            ->assertRedirect(route('login'));
    }
}
