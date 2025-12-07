<?php

namespace App\Http\Requests\Quiz;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuizRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // TODO: Vérifier si l'utilisateur peut modifier ce quiz
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'passing_score' => 'sometimes|required|integer|min:0|max:100',
            'time_limit_minutes' => 'nullable|integer|min:0',
            'attempts_allowed' => 'sometimes|required|integer|min:-1',
            'shuffle_questions' => 'boolean',
            'shuffle_answers' => 'boolean',
            'show_results_immediately' => 'boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Le titre du quiz est obligatoire.',
            'title.string' => 'Le titre doit être une chaîne de caractères.',
            'title.max' => 'Le titre ne peut pas dépasser 255 caractères.',
            'description.string' => 'La description doit être une chaîne de caractères.',
            'passing_score.required' => 'Le score de passage est obligatoire.',
            'passing_score.integer' => 'Le score de passage doit être un nombre entier.',
            'passing_score.min' => 'Le score de passage doit être d\'au moins 0.',
            'passing_score.max' => 'Le score de passage ne peut pas dépasser 100.',
            'time_limit_minutes.integer' => 'La limite de temps doit être un nombre entier.',
            'time_limit_minutes.min' => 'La limite de temps doit être d\'au moins 0.',
            'attempts_allowed.required' => 'Le nombre de tentatives autorisées est obligatoire.',
            'attempts_allowed.integer' => 'Le nombre de tentatives doit être un nombre entier.',
            'attempts_allowed.min' => 'Le nombre de tentatives doit être d\'au moins -1.',
            'shuffle_questions.boolean' => 'Le mélange des questions doit être vrai ou faux.',
            'shuffle_answers.boolean' => 'Le mélange des réponses doit être vrai ou faux.',
            'show_results_immediately.boolean' => 'L\'affichage immédiat des résultats doit être vrai ou faux.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'titre du quiz',
            'description' => 'description',
            'passing_score' => 'score de passage',
            'time_limit_minutes' => 'limite de temps',
            'attempts_allowed' => 'tentatives autorisées',
            'shuffle_questions' => 'mélange des questions',
            'shuffle_answers' => 'mélange des réponses',
            'show_results_immediately' => 'affichage immédiat des résultats',
        ];
    }
}
