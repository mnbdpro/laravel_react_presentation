<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserAnswer>
 */
class UserAnswerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $question = \App\Models\Question::factory()->create();
        $isText = $question->type === 'text';

        if ($isText) {
            $answerText = $this->faker->paragraph();
            $answerId = null;
            $isCorrect = $this->faker->boolean(50); // random for text
        } else {
            $answers = \App\Models\Answer::factory()->count($this->faker->numberBetween(2, 4))->create(['question_id' => $question->id]);
            $chosenAnswer = $this->faker->randomElement($answers);
            $answerId = $chosenAnswer->id;
            $answerText = null;
            $isCorrect = $chosenAnswer->is_correct;
        }

        return [
            'attempt_id' => \App\Models\QuizAttempt::factory(),
            'question_id' => $question->id,
            'answer_id' => $answerId,
            'answer_text' => $answerText,
            'is_correct' => $isCorrect,
        ];
    }
}
