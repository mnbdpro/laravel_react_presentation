<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuizAnswerCorrected extends Notification implements ShouldQueue
{
    use Queueable;

    public $userAnswer;

    /**
     * Create a new notification instance.
     */
    public function __construct($userAnswer)
    {
        $this->userAnswer = $userAnswer;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $question = $this->userAnswer->question;
        $quiz = $question->quiz;

        return (new MailMessage())
            ->subject('Your quiz answer has been corrected')
            ->line("Your answer for question '{$question->content}' in quiz '{$quiz->title}' has been reviewed.")
            ->line("Points awarded: {$this->userAnswer->points_awarded}/{$question->points}")
            ->when($this->userAnswer->feedback, fn ($mail) => $mail->line("Feedback: {$this->userAnswer->feedback}"))
            ->action('View Quiz Results', route('quiz.attempts.show', $this->userAnswer->attempt))
            ->line('Thank you for participating!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
