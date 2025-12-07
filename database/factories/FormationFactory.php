<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Formation>
 */
class FormationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement([
            'Hypertension Artérielle',
            'Vaccination',
            'Diabète de type 2',
            'Maladies infectieuses',
            'Médecine d\'urgence',
            'Pédiatrie de base',
            'Gérontologie',
            'Oncologie',
            'Médecine du sport',
            'Santé mentale',
        ]);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.now()->timestamp.'-'.Str::random(4),
            'description' => fake()->paragraph(),
            'category_id' => Category::factory(),
            'duration_hours' => fake()->numberBetween(1, 50),
            'level' => fake()->randomElement(['beginner', 'intermediate', 'advanced']),
            'status' => fake()->randomElement(['draft', 'published', 'archived']),
            'created_by' => User::factory(),
        ];
    }
}
