<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Cours;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Fournit les cours d'un enseignant et leurs classes pour les listes de choix des boutons « Ajouter ».
 */
readonly class OptionsCoursEnseignant
{
    /**
     * Retourne les cours de l'enseignant triés par nom, avec leurs classes.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ObtenirCoursParEnseignant(User $user): Collection
    {
        $cours = $user->cours()
            ->with(['classes' => fn ($q) => $q->orderBy('numero')->select('id', 'cours_id', 'numero', 'nom')])
            ->orderBy('nom_cours')
            ->get(['id', 'nom_cours', 'code', 'groupe']);

        return $cours->map(fn (Cours $cours) => $this->construireOption($cours))->values();
    }

    /**
     * Construit l'option d'un cours avec ses classes.
     *
     * @return array<string, mixed>
     */
    private function construireOption(Cours $cours): array
    {
        return [
            'id' => $cours->id,
            'nom_cours' => $cours->nom_cours,
            'code' => $cours->code,
            'groupe' => $cours->groupe,
            'classes' => $cours->classes->map(fn (Classe $classe) => $classe->only('id', 'numero', 'nom'))->values(),
        ];
    }
}
