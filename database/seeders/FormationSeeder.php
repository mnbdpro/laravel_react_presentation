<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Chapter;
use App\Models\Enrollment;
use App\Models\Formation;
use Illuminate\Database\Seeder;

class FormationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create some categories first
        $categories = Category::factory()->count(5)->create();

        // Create formations with chapters
        Formation::factory()->count(8)->create()->each(function ($formation) {
            // Create 3-5 chapters per formation
            Chapter::factory()->count(fake()->numberBetween(3, 5))->create([
                'formation_id' => $formation->id,
            ]);
        });

        // Create some enrollments
        Enrollment::factory()->count(20)->create();
    }
}
