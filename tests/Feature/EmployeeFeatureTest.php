<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeFeatureTest extends TestCase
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

    public function test_search_by_employee_name(): void
    {
        $this->withoutVite();

        $first = Employee::factory()->create();
        $first->user->update(['name' => 'Ahmad Hassan']);

        $second = Employee::factory()->create();
        $second->user->update(['name' => 'Sara Ali']);

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $first->department_id
        );

        $this->actingAs($hr)
            ->get(route('employees.index', ['search' => 'Ahmad']))
            ->assertOk()
            ->assertViewHas('employees', function ($employees) use ($first) {
                return $employees->getCollection()->modelKeys()
                    === [$first->id];
            });
    }

    public function test_filter_by_department(): void
    {
        $this->withoutVite();

        $first = Employee::factory()->create();

        $department = Department::create([
            'name' => 'قسم المالية للاختبار',
            'name_en' => 'Test Finance Department',
        ]);

        $second = Employee::factory()->create([
            'department_id' => $department->id,
        ]);

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $first->department_id
        );

        $this->actingAs($hr)
            ->get(route('employees.index', [
                'department_id' => $department->id,
            ]))
            ->assertOk()
            ->assertViewHas('employees', function ($employees) use ($second) {
                return $employees->getCollection()->modelKeys()
                    === [$second->id];
            });
    }

    public function test_only_eligible_accounts_are_selectable(): void
    {
        $this->withoutVite();

        $employee = Employee::factory()->create();

        $deleted = Employee::factory()->create();
        $deleted->delete();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $employee->department_id
        );

        $available = $this->createUser(
            Role::CLERK,
            $employee->department_id
        );

        $citizen = $this->createUser(
            Role::CITIZEN,
            $employee->department_id
        );

        $response = $this->actingAs($hr)
            ->get(route('employees.create'));

        $response->assertOk();

        $response->assertViewHas(
            'users',
            function ($users) use (
                $available,
                $citizen,
                $employee,
                $deleted
            ) {
                $ids = $users->modelKeys();

                return in_array($available->id, $ids, true)
                    && ! in_array($citizen->id, $ids, true)
                    && ! in_array($employee->user_id, $ids, true)
                    && ! in_array($deleted->user_id, $ids, true);
            }
        );
    }

    public function test_soft_deleted_employee_cannot_be_duplicated(): void
    {
        $employee = Employee::factory()->create();
        $employee->delete();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $employee->department_id
        );

        $this->actingAs($hr)
            ->post(route('employees.store'), [
                'user_id' => $employee->user_id,
                'position' => 'Accountant',
                'department_id' => $employee->department_id,
                'hire_date' => '2024-01-15',
                'salary' => '1000.00',
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertSame(
            1,
            Employee::withTrashed()
                ->where('user_id', $employee->user_id)
                ->count()
        );
    }

    public function test_employee_page_supports_arabic_and_english(): void
    {
        $this->withoutVite();

        $employee = Employee::factory()->create();

        $hr = $this->createUser(
            Role::HR_MANAGER,
            $employee->department_id
        );

        $this->actingAs($hr)
            ->withSession(['locale' => 'ar'])
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('إضافة موظف');

        $this->actingAs($hr)
            ->withSession(['locale' => 'en'])
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Add Employee');
    }

    public function test_arabic_validation_message(): void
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

        $this->actingAs($hr)
            ->withSession(['locale' => 'ar'])
            ->post(route('employees.store'), [
                'user_id' => $staff->id,
                'position' => 'Accountant',
                'department_id' => $employee->department_id,
                'hire_date' => '2024-01-15',
                'salary' => '-500',
            ])
            ->assertSessionHasErrors([
                'salary' => 'لا يمكن أن يكون الراتب سالباً.',
            ]);
    }
}
