<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;

class QuizAttemptPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('quiz_attempts.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, QuizAttempt $quizAttempt): bool
    {
        // Propriétaire attempt
        if ($quizAttempt->user_id == $user->id) {
            return true;
        }

        // Utilisateurs avec permission de voir les attempts
        return $user->can('quiz_attempts.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Quiz $quiz): bool
    {
        // Check if user has Apprenant role
        $hasApprenantRole = \Illuminate\Support\Facades\DB::table('model_has_roles')
            ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
            ->where('model_has_roles.model_type', get_class($user))
            ->where('model_has_roles.model_id', $user->id)
            ->where('roles.name', 'Apprenant')
            ->exists();

        if (! $hasApprenantRole) {
            return false;
        }

        $attemptsCount = $quiz->attempts()
            ->where('user_id', $user->id)
            ->where('status', \App\Models\QuizAttempt::STATUS_COMPLETED)
            ->count();

        $attemptsAllowed = $quiz->attempts_allowed;

        return $attemptsAllowed === null || $attemptsAllowed == -1 || $attemptsCount < $attemptsAllowed;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, QuizAttempt $quizAttempt): bool
    {
        // Propriétaire uniquement
        return $quizAttempt->user_id == $user->id;
    }

    /**
     * Determine whether the user can answer questions in the attempt.
     */
    public function answer(User $user, QuizAttempt $quizAttempt): bool
    {
        // Vérifier si l'utilisateur a le rôle Apprenant
        if (! $user->hasRole('Apprenant')) {
            return false;
        }

        // Vérifier si l'utilisateur est inscrit à la formation du quiz
        $isEnrolled = $user->enrollments()
            ->where('formation_id', $quizAttempt->quiz->formation_id)
            ->where('status', 'enrolled')
            ->exists();

        if (! $isEnrolled) {
            return false;
        }

        // Propriétaire uniquement et attempt en cours
        return $quizAttempt->user_id == $user->id && $quizAttempt->status === \App\Models\QuizAttempt::STATUS_IN_PROGRESS;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, QuizAttempt $quizAttempt): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, QuizAttempt $quizAttempt): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, QuizAttempt $quizAttempt): bool
    {
        return false;
    }
}
