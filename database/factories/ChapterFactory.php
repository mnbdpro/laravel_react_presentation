<?php

namespace Database\Factories;

use App\Models\Formation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Chapter>
 */
class ChapterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement([
            'Introduction',
            'Diagnostic',
            'Traitement',
            'Prévention',
            'Cas cliniques',
            'Révision',
            'Évaluation',
        ]);

        return [
            'formation_id' => Formation::factory(),
            'title' => $title,
            'slug' => Str::slug($title.'-'.fake()->unique()->numberBetween(1, 10000)),
            'content' => fake()->paragraphs(3, true),
            'order' => fake()->numberBetween(1, 10),
            'duration_minutes' => fake()->numberBetween(30, 120),
        ];
    }
}
