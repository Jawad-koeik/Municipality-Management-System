<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DepartmentSeeder::class,
        ]);

        // Demo accounts all use the password "password": never seed them in production.
        if (! app()->isProduction()) {
            $this->call(UserSeeder::class);
        }
    }
}
