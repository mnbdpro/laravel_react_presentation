<?php

namespace App\Events;

use App\Models\Question;
use App\Models\QuizAttempt;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QuizQuestionAnswered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public QuizAttempt $attempt,
        public Question $question,
        public bool $isCorrect
    ) {}
}
