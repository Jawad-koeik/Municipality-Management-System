<?php

namespace Database\Factories;

use App\Models\Citizen;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Runs only if a test doesn't supply its own citizen
            'citizen_id' => function () {
                $role = Role::firstOrCreate(['slug' => Role::CITIZEN], ['name' => 'Citizen']);
                $user = User::factory()->create(['role_id' => $role->id, 'status' => 'active']);

                return Citizen::create([
                    'user_id' => $user->id,
                    'national_id' => fake()->unique()->numerify('##########'),
                    'address' => fake()->address(),
                    'contact' => fake()->numerify('03######'),
                    'date_of_birth' => '1995-05-10',
                ])->id;
            },
            'type' => 'residency',
            'description' => fake()->sentence(),
            'submission_date' => now(),
        ];
    }
}
