<?php

namespace App\Http\Requests\Classe;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valide la création d'une classe depuis la page de gestion.
 */
class StoreClasseGestionRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retourne les règles de validation d'une classe.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'cours_id' => ['required', 'integer',
                Rule::exists('cours', 'id')->where('enseignant_id', $this->user()->id),
            ],
            'numero' => ['required', 'digits:5',
                Rule::unique('classes')->where('cours_id', (int) $this->input('cours_id')),
            ],
            'nom' => ['nullable', 'string', 'max:100'],
            'jour_semaine' => ['nullable', 'string', 'max:20'],
            'plage_horaire' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Retourne les messages d'erreur de validation personnalisés pour une classe.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cours_id.required' => __('classe.cours_id.required'),
            'cours_id.integer' => __('classe.cours_id.integer'),
            'cours_id.exists' => __('classe.cours_id.exists'),
            'numero.required' => __('classe.numero.required'),
            'numero.digits' => __('classe.numero.digits'),
            'numero.unique' => __('classe.numero.unique'),
            'nom.string' => __('classe.nom.string'),
            'nom.max' => __('classe.nom.max'),
            'jour_semaine.string' => __('classe.jour_semaine.string'),
            'jour_semaine.max' => __('classe.jour_semaine.max'),
            'plage_horaire.string' => __('classe.plage_horaire.string'),
            'plage_horaire.max' => __('classe.plage_horaire.max'),
        ];
    }

    /**
     * Retourne les données validées de la classe, sans le cours choisi.
     *
     * @return array<string, mixed>
     */
    public function donneesClasse(): array
    {
        return collect($this->validated())->except('cours_id')->all();
    }
}
