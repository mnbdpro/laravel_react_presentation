<?php

namespace App\Http\Requests\Quiz;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnswerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // TODO: Vérifier si l'utilisateur peut répondre à cette question (tentative en cours, etc.)
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [];

        // Supposons que le type de question est passé ou récupéré
        // Pour l'exemple, on utilise une logique conditionnelle
        // En pratique, il faudrait récupérer le type de question depuis la DB

        $questionType = $this->input('question_type'); // ou depuis route parameter

        switch ($questionType) {
            case 'single':
                $rules['answer_id'] = 'required|integer|exists:answers,id';
                break;
            case 'multiple':
                $rules['answer_ids'] = 'required|array|min:1';
                $rules['answer_ids.*'] = 'integer|exists:answers,id';
                break;
            case 'boolean':
                $rules['answer'] = 'required|boolean';
                break;
            case 'text':
                $rules['answer_text'] = 'required|string|max:1000';
                break;
            default:
                // Type invalide
                $rules['question_type'] = 'in:single,multiple,boolean,text';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answer_id.required' => 'Veuillez sélectionner une réponse.',
            'answer_id.integer' => 'L\'identifiant de la réponse doit être un nombre entier.',
            'answer_id.exists' => 'La réponse sélectionnée n\'existe pas.',
            'answer_ids.required' => 'Veuillez sélectionner au moins une réponse.',
            'answer_ids.array' => 'Les réponses doivent être un tableau.',
            'answer_ids.min' => 'Veuillez sélectionner au moins une réponse.',
            'answer_ids.*.integer' => 'Chaque identifiant de réponse doit être un nombre entier.',
            'answer_ids.*.exists' => 'Une des réponses sélectionnées n\'existe pas.',
            'answer.required' => 'Veuillez répondre par vrai ou faux.',
            'answer.boolean' => 'La réponse doit être vrai ou faux.',
            'answer_text.required' => 'Veuillez saisir votre réponse.',
            'answer_text.string' => 'La réponse doit être une chaîne de caractères.',
            'answer_text.max' => 'La réponse ne peut pas dépasser 1000 caractères.',
            'question_type.in' => 'Le type de question est invalide.',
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
            'answer_id' => 'réponse sélectionnée',
            'answer_ids' => 'réponses sélectionnées',
            'answer' => 'réponse vrai/faux',
            'answer_text' => 'réponse textuelle',
            'question_type' => 'type de question',
        ];
    }
}
