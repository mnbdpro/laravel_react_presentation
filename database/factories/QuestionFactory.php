<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_id' => \App\Models\Quiz::factory(),
            'type' => $this->faker->randomElement(['single', 'multiple', 'boolean', 'text']),
            'question_text' => $this->faker->sentence(10).'?',
            'points' => $this->faker->numberBetween(1, 5),
            'order' => $this->faker->unique()->numberBetween(1, 100),
            'difficulty' => $this->faker->randomElement(['easy', 'medium', 'hard']),
            'explanation' => $this->faker->optional(0.6)->paragraph(),
        ];
    }

    public function single(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'single',
        ]);
    }

    public function multiple(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'multiple',
        ]);
    }

    public function boolean(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'boolean',
            'question_text' => $this->faker->sentence(8).' (True/False)?',
        ]);
    }

    public function text(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'text',
            'question_text' => $this->faker->sentence(8).'?',
        ]);
    }
}
