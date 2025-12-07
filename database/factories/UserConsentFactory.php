<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserConsent>
 */
class UserConsentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'consent_type' => $this->faker->randomElement(['data_processing', 'marketing', 'analytics', 'newsletter']),
            'granted' => $this->faker->boolean(80), // 80% chance of granted
            'granted_at' => $this->faker->optional()->dateTimeBetween('-1 year', 'now'),
            'revoked_at' => null,
            'ip_address' => $this->faker->ipv4(),
        ];
    }
}
