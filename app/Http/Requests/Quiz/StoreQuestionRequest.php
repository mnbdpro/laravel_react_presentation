<?php

namespace App\Http\Requests\Quiz;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // TODO: Vérifier si l'utilisateur peut créer une question pour ce quiz
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'type' => 'required|in:single,multiple,boolean,text',
            'question_text' => 'required|string|max:500',
            'points' => 'required|integer|min:0',
            'order' => 'integer|min:0',
            'explanation' => 'nullable|string|max:1000',
        ];

        $type = $this->input('type');

        // Validation des réponses selon le type
        if (in_array($type, ['single', 'multiple'])) {
            $rules['answers'] = 'required|array|min:2|max:10';
            $rules['answers.*.answer_text'] = 'required|string|max:255';
            $rules['answers.*.is_correct'] = 'boolean';
            $rules['answers.*.order'] = 'integer|min:0';
        } elseif (in_array($type, ['boolean', 'text'])) {
            // Pas de réponses pour boolean et text
            $rules['answers'] = 'prohibited';
        }

        return $rules;
    }

    /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $type = $this->input('type');
            $answers = $this->input('answers', []);

            if (in_array($type, ['single', 'multiple'])) {
                $correctCount = collect($answers)->where('is_correct', true)->count();

                if ($type === 'single' && $correctCount !== 1) {
                    $validator->errors()->add('answers', 'Pour une question à choix unique, exactement une réponse doit être correcte.');
                } elseif ($type === 'multiple' && $correctCount < 1) {
                    $validator->errors()->add('answers', 'Pour une question à choix multiples, au moins une réponse doit être correcte.');
                }
            }
        });
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Le type de question est obligatoire.',
            'type.in' => 'Le type de question doit être : single, multiple, boolean ou text.',
            'question_text.required' => 'Le texte de la question est obligatoire.',
            'question_text.string' => 'Le texte de la question doit être une chaîne de caractères.',
            'question_text.max' => 'Le texte de la question ne peut pas dépasser 500 caractères.',
            'points.required' => 'Le nombre de points est obligatoire.',
            'points.integer' => 'Le nombre de points doit être un nombre entier.',
            'points.min' => 'Le nombre de points doit être d\'au moins 0.',
            'order.integer' => 'L\'ordre doit être un nombre entier.',
            'order.min' => 'L\'ordre doit être d\'au moins 0.',
            'explanation.string' => 'L\'explication doit être une chaîne de caractères.',
            'explanation.max' => 'L\'explication ne peut pas dépasser 1000 caractères.',
            'answers.required' => 'Les réponses sont obligatoires pour ce type de question.',
            'answers.array' => 'Les réponses doivent être un tableau.',
            'answers.min' => 'Au moins 2 réponses sont requises.',
            'answers.max' => 'Maximum 10 réponses autorisées.',
            'answers.prohibited' => 'Les réponses ne sont pas autorisées pour ce type de question.',
            'answers.*.answer_text.required' => 'Le texte de la réponse est obligatoire.',
            'answers.*.answer_text.string' => 'Le texte de la réponse doit être une chaîne de caractères.',
            'answers.*.answer_text.max' => 'Le texte de la réponse ne peut pas dépasser 255 caractères.',
            'answers.*.is_correct.boolean' => 'Le champ correct doit être vrai ou faux.',
            'answers.*.order.integer' => 'L\'ordre de la réponse doit être un nombre entier.',
            'answers.*.order.min' => 'L\'ordre de la réponse doit être d\'au moins 0.',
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
            'type' => 'type de question',
            'question_text' => 'texte de la question',
            'points' => 'points',
            'order' => 'ordre',
            'explanation' => 'explication',
            'answers' => 'réponses',
            'answers.*.answer_text' => 'texte de la réponse',
            'answers.*.is_correct' => 'réponse correcte',
            'answers.*.order' => 'ordre de la réponse',
        ];
    }
}
