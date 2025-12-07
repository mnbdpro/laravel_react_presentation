<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ConsentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define consent types
        $types = [
            ['type' => 'data_processing', 'required' => true],
            ['type' => 'marketing', 'required' => false],
            ['type' => 'analytics', 'required' => false],
            ['type' => 'newsletter', 'required' => false],
        ];

        // Get all existing users
        $users = \App\Models\User::all();

        foreach ($users as $user) {
            foreach ($types as $consentType) {
                $granted = $consentType['required'] ? true : \fake()->boolean(70);

                \App\Models\UserConsent::updateOrCreate(
                    ['user_id' => $user->id, 'consent_type' => $consentType['type']],
                    [
                        'user_id' => $user->id,
                        'consent_type' => $consentType['type'],
                        'granted' => $granted,
                        'granted_at' => $granted ? \now() : null,
                        'revoked_at' => null,
                        'ip_address' => \fake()->ipv4(),
                    ]
                );
            }
        }
    }
}
