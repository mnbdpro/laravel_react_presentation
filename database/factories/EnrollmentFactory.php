<?php

namespace Database\Factories;

use App\Models\Formation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(['enrolled', 'in_progress', 'completed']);
        $enrolledAt = fake()->dateTimeBetween('-1 year', 'now');
        $completedAt = null;
        $progress = 0;

        if ($status === 'in_progress') {
            $progress = fake()->numberBetween(1, 99);
        } elseif ($status === 'completed') {
            $completedAt = fake()->dateTimeBetween($enrolledAt, 'now');
            $progress = 100;
        }

        return [
            'user_id' => User::factory(),
            'formation_id' => Formation::factory(),
            'status' => $status,
            'enrolled_at' => $enrolledAt,
            'completed_at' => $completedAt,
            'progress_percentage' => $progress,
        ];
    }
}
