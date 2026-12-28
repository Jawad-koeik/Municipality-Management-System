<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'department_id' => fn () => Department::firstOrCreate(
                ['name' => 'قسم الاختبار'],
                ['name_en' => 'Test Department']
            )->id,

            'user_id' => function (array $attributes) {
                $role = Role::firstOrCreate(
                    ['slug' => Role::CLERK],
                    ['name' => Role::LABELS[Role::CLERK]]
                );

                return User::factory()->create([
                    'role_id' => $role->id,
                    'department_id' => $attributes['department_id'],
                    'status' => 'active',
                ])->id;
            },

            'position' => fake()->jobTitle(),
            'hire_date' => fake()->date(),
            'salary' => fake()->randomFloat(2, 500, 3000),
        ];
    }
}
