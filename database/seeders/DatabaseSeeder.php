<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Production seeders
        $this->call([
            RoleSeeder::class,
            ConsentSeeder::class,
            SuperAdminSeeder::class,
        ]);

        // Development seeders (only in local/development)
        if (\app()->environment(['local', 'development'])) {
            $this->call([
                FormationSeeder::class,
            ]);
        }
    }
}
