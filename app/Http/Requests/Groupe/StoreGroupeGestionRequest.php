<?php

namespace App\Http\Requests\Groupe;

use App\Models\Classe;
use App\Models\Thematique;
use App\Rules\TemoinPartageUneThematique;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valide la création d'un groupe depuis la page de gestion.
 */
class StoreGroupeGestionRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retourne les règles de validation d'un groupe.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $classeId = (int) $this->input('classe_id');

        return [
            'classe_id' => ['required', 'integer',
                Rule::exists('classes', 'id')->whereIn('cours_id', $this->user()->cours()->pluck('id')->all()),
            ],
            'membres' => ['required', 'array', 'min:1'],
            'membres.*' => ['integer', 'distinct',
                Rule::exists('classe_etudiant', 'user_id')->where('classe_id', $classeId),
                Rule::notIn(Classe::find($classeId)?->etudiantsDejaGroupes() ?? []),
            ],
            'thematiques' => ['required', 'array', 'min:1', 'max:3'],
            'thematiques.*' => ['integer', 'distinct',
                Rule::in(Thematique::visiblesPar($this->user())->pluck('id')->all()),
            ],
            'personne_agee_id' => ['nullable', 'integer',
                Rule::exists('users', 'id')->where('role', 'personne_agee')->where('statut', 'actif'),
                new TemoinPartageUneThematique((array) $this->input('thematiques')),
            ],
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
            'classe_id.required' => __('groupe.classe_id.required'),
            'classe_id.integer' => __('groupe.classe_id.integer'),
            'classe_id.exists' => __('groupe.classe_id.exists'),
            'membres.required' => __('groupe.membres.required'),
            'membres.array' => __('groupe.membres.array'),
            'membres.min' => __('groupe.membres.required'),
            'membres.*.integer' => __('groupe.membres.integer'),
            'membres.*.distinct' => __('groupe.membres.integer'),
            'membres.*.exists' => __('groupe.membres.classe'),
            'membres.*.not_in' => __('groupe.membres.deja_groupe'),
            'thematiques.required' => __('groupe.thematiques.required'),
            'thematiques.array' => __('groupe.thematiques.array'),
            'thematiques.min' => __('groupe.thematiques.min'),
            'thematiques.max' => __('groupe.thematiques.max'),
            'thematiques.*.integer' => __('groupe.thematiques.integer'),
            'thematiques.*.distinct' => __('groupe.thematiques.integer'),
            'thematiques.*.in' => __('groupe.thematiques.exists'),
            'personne_agee_id.integer' => __('groupe_temoin.personne_agee_id.integer'),
            'personne_agee_id.exists' => __('groupe_temoin.personne_agee_id.exists'),
        ];
    }
}
