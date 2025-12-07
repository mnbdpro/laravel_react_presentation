<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL', 'admin@lms-sante-pro.com');
        $password = env('SUPER_ADMIN_PASSWORD', 'password');

        $user = \App\Models\User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Administrateur',
                'password' => \Illuminate\Support\Facades\Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $user->assignRole('Super Administrateur');
    }
}
