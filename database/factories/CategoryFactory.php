<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement(['Cardiologie', 'Pédiatrie', 'Neurologie', 'Dermatologie', 'Ophtalmologie', 'Gynécologie', 'Urologie', 'Orthopédie', 'Psychiatrie', 'Médecine générale']);

        return [
            'name' => $name,
            'slug' => Str::slug($name.'-'.fake()->numberBetween(1, 10000)),
            'description' => fake()->sentence(),
            'parent_id' => null,
        ];
    }

    public function withParent(?Category $parent = null): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent ? $parent->id : Category::factory(),
        ]);
    }
}
