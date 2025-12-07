<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formation_id' => \App\Models\Formation::factory(),
            'title' => $this->faker->sentence(6),
            'description' => $this->faker->paragraph(),
            'passing_score' => $this->faker->numberBetween(50, 90),
            'time_limit_minutes' => $this->faker->optional(0.7)->numberBetween(10, 120),
            'attempts_allowed' => $this->faker->numberBetween(1, 5),
            'shuffle_questions' => $this->faker->boolean(30),
            'shuffle_answers' => $this->faker->boolean(50),
            'show_results_immediately' => $this->faker->boolean(80),
            'published_at' => now(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'time_limit_minutes' => $this->faker->numberBetween(15, 60),
            'show_results_immediately' => true,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'description' => null,
            'time_limit_minutes' => null,
            'show_results_immediately' => false,
        ]);
    }
}
