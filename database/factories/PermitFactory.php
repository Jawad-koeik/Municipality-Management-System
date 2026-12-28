<?php

namespace Database\Factories;

use App\Models\Citizen;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permit>
 */
class PermitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(Permit::TYPES),
            'applicant_id' => fn () => Citizen::create([
                'user_id' => User::factory()->create()->id,
                'national_id' => fake()->unique()->numerify('##########'),
                'address' => fake()->address(),
                'contact' => fake()->phoneNumber(),
                'date_of_birth' => fake()->date(),
            ])->id,
        ];
    }

    public function forCitizen(Citizen $citizen): static
    {
        return $this->state(fn () => [
            'applicant_id' => $citizen->id,
        ]);
    }
}
