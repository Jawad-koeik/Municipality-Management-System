<?php

namespace Database\Factories;

use App\Models\Citizen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Citizen>
 */
class CitizenFactory extends Factory
{
    protected $model = Citizen::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'national_id' => fake()->unique()->numerify('##########'),
            'address' => fake()->address(),
            'contact' => fake()->phoneNumber(),
            'date_of_birth' => fake()->date('Y-m-d', '-18 years'),
        ];
    }
}
