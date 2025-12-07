<?php

namespace Database\Seeders;

use Faker\Generator;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = app(Generator::class);

        // Create sample quizzes with questions and answers
        \App\Models\Quiz::factory()->count(5)->create()->each(function ($quiz) use ($faker) {
            // Create 5-10 questions per quiz
            $questions = \App\Models\Question::factory()->count($faker->numberBetween(5, 10))->create(['quiz_id' => $quiz->id]);

            foreach ($questions as $question) {
                if ($question->type === 'text') {
                    // Text questions don't have predefined answers
                    continue;
                }

                $numAnswers = $question->type === 'boolean' ? 2 : $faker->numberBetween(3, 5);
                $correctCount = $question->type === 'single' ? 1 : ($question->type === 'multiple' ? $faker->numberBetween(1, 3) : 1);

                // Create answers
                for ($i = 0; $i < $numAnswers; $i++) {
                    \App\Models\Answer::factory()->create([
                        'question_id' => $question->id,
                        'is_correct' => $i < $correctCount,
                        'order' => $i + 1,
                    ]);
                }
            }
        });

        // Create some quiz attempts
        \App\Models\QuizAttempt::factory()->count(20)->create()->each(function ($attempt) use ($faker) {
            $questions = $attempt->quiz->questions;

            foreach ($questions as $question) {
                if ($question->type === 'text') {
                    \App\Models\UserAnswer::factory()->create([
                        'attempt_id' => $attempt->id,
                        'question_id' => $question->id,
                        'answer_text' => $faker->paragraph(),
                        'is_correct' => $faker->boolean(60),
                    ]);
                } else {
                    $answers = $question->answers;
                    $chosenAnswer = $faker->randomElement($answers);
                    \App\Models\UserAnswer::factory()->create([
                        'attempt_id' => $attempt->id,
                        'question_id' => $question->id,
                        'answer_id' => $chosenAnswer->id,
                        'is_correct' => $chosenAnswer->is_correct,
                    ]);
                }
            }
        });
    }
}
