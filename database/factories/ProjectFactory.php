
<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 year', '+1 year');

        return [
            'name' => fake()->unique()->sentence(3),
            'department_id' => Department::query()->inRandomOrder()->value('id'),
            'budget' => fake()->randomFloat(2, 0, 1000000),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => fake()->dateTimeBetween(
                $startDate,
                '+2 years'
            )->format('Y-m-d'),
            'status' => 'planned',
        ];
    }
}
