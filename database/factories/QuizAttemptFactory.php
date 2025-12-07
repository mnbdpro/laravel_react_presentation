<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuizAttempt>
 */
class QuizAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = $this->faker->dateTimeBetween('-1 week', 'now');
        $completedAt = $this->faker->optional(0.8)->dateTimeBetween($startedAt, 'now');
        $timeSpent = $completedAt ? $startedAt->diff($completedAt)->s : null;
        $score = $completedAt ? $this->faker->randomFloat(2, 0, 100) : 0;
        $passed = $score >= 70; // assuming default passing score

        return [
            'quiz_id' => \App\Models\Quiz::factory(),
            'user_id' => \App\Models\User::factory(),
            'status' => \App\Models\QuizAttempt::STATUS_IN_PROGRESS,
            'score' => $score,
            'passed' => $passed,
            'started_at' => $startedAt,
            'completed_at' => $completedAt,
            'time_spent_seconds' => $timeSpent,
        ];
    }

    public function completed(): static
    {
        return $this->state(function (array $attributes) {
            $startedAt = $this->faker->dateTimeBetween('-1 week', '-1 hour');
            $completedAt = $this->faker->dateTimeBetween($startedAt, 'now');
            $timeSpent = $startedAt->diff($completedAt)->s;
            $score = $this->faker->randomFloat(2, 0, 100);
            $passed = $score >= 70;

            return [
                'status' => \App\Models\QuizAttempt::STATUS_COMPLETED,
                'score' => $score,
                'passed' => $passed,
                'started_at' => $startedAt,
                'completed_at' => $completedAt,
                'time_spent_seconds' => $timeSpent,
            ];
        });
    }

    public function inProgress(): static
    {
        return $this->state(function (array $attributes) {
            $startedAt = $this->faker->dateTimeBetween('-1 hour', 'now');

            return [
                'status' => \App\Models\QuizAttempt::STATUS_IN_PROGRESS,
                'score' => 0,
                'passed' => false,
                'started_at' => $startedAt,
                'completed_at' => null,
                'time_spent_seconds' => null,
            ];
        });
    }

    public function abandoned(): static
    {
        return $this->state(function (array $attributes) {
            $startedAt = $this->faker->dateTimeBetween('-2 days', '-1 hour');
            $timeSpent = $this->faker->numberBetween(60, 3600);

            return [
                'status' => \App\Models\QuizAttempt::STATUS_ABANDONED,
                'score' => $this->faker->randomFloat(2, 0, 50),
                'passed' => false,
                'started_at' => $startedAt,
                'completed_at' => null,
                'time_spent_seconds' => $timeSpent,
            ];
        });
    }
}
