<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory()->state([
                'department_id' => fn () => Department::firstOrCreate(
                    ['name' => 'قسم الاختبار'],
                    ['name_en' => 'Test Department']
                )->id,
            ]),
            'title' => fake()->sentence(3),
            'assignee_id' => User::factory()->state([
                'role_id' => fn () => Role::firstOrCreate(
                    ['slug' => Role::CLERK],
                    ['name' => Role::LABELS[Role::CLERK]]
                )->id,
                'status' => 'active',
            ]),
            'status' => 'todo',
            'start_date' => null,
            'end_date' => null,
        ];
    }
}
