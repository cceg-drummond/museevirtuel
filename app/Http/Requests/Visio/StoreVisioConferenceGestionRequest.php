<?php

namespace App\Http\Requests\Visio;

use App\Models\Classe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la création d'une visioconférence depuis la page de gestion.
 */
class StoreVisioConferenceGestionRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retourne les règles de validation pour la création d'une visioconférence.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'cours_id' => ['required', 'integer',
                Rule::exists('cours', 'id')->where('enseignant_id', $this->user()->id),
            ],
            'titre' => ['required', 'string', 'max:255'],
            'groupe_id' => ['nullable', 'integer',
                Rule::exists('groupes', 'id')->whereIn('classe_id', $this->classesDuCoursChoisi()),
            ],
            'scheduled_at' => ['nullable', 'date'],
        ];
    }

    /**
     * Retourne les messages d'erreur de validation personnalisés.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cours_id.required' => __('visio_conference.cours_id.required'),
            'cours_id.integer' => __('visio_conference.cours_id.integer'),
            'cours_id.exists' => __('visio_conference.cours_id.exists'),
            'titre.required' => __('visio_conference.titre.required'),
            'titre.string' => __('visio_conference.titre.string'),
            'titre.max' => __('visio_conference.titre.max'),
            'groupe_id.integer' => __('visio_conference.groupe_id.integer'),
            'groupe_id.exists' => __('visio.groupe_invalid'),
            'scheduled_at.date' => __('visio_conference.scheduled_at.date'),
        ];
    }

    /**
     * Retourne les identifiants des classes du cours choisi dans le formulaire.
     *
     * @return list<int>
     */
    private function classesDuCoursChoisi(): array
    {
        return Classe::query()
            ->where('cours_id', (int) $this->input('cours_id'))
            ->pluck('id')
            ->all();
    }
}
