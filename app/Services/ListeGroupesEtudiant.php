<?php

namespace App\Services;

use App\Models\Cours;
use App\Models\Groupe;
use App\Models\GroupeTache;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Construit les cartes de la page Mes groupes de l'étudiant.
 */
class ListeGroupesEtudiant
{
    /**
     * Retourne une carte par cours non verrouillé de l'étudiant, avec son groupe, ses membres, l'aîné et ses tâches à faire.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function pourEtudiant(User $user): Collection
    {
        $cours = $user->coursInscrits()
            ->where('is_verrouille', false)
            ->orderBy('nom_cours')
            ->get(['id', 'nom_cours', 'code', 'groupe']);

        $classesParCours = $user->classesInscrites()
            ->whereIn('classes.cours_id', $cours->pluck('id'))
            ->orderBy('classes.id')
            ->get(['classes.id', 'classes.cours_id'])
            ->unique('cours_id')
            ->keyBy('cours_id');

        $groupesParCours = $user->groupeParCours($cours->pluck('id'), ['membres', 'temoin:id,prenom,nom']);
        $numeros = Groupe::numerosParClasses($groupesParCours->pluck('classe_id'));
        $tachesParGroupe = GroupeTache::whereIn('groupe_id', $groupesParCours->pluck('id'))
            ->where('assigne_a', $user->id)
            ->whereNull('completed_at')
            ->selectRaw('groupe_id, count(*) as total')
            ->groupBy('groupe_id')
            ->pluck('total', 'groupe_id');

        return $cours->map(fn (Cours $c) => [
            ...$c->only('id', 'nom_cours', 'code', 'groupe'),
            'classe_id' => $classesParCours->get($c->id)?->id,
            'mon_groupe' => $this->detailsGroupe($groupesParCours->get($c->id), $numeros, $tachesParGroupe),
        ]);
    }

    /**
     * Construit le résumé du groupe de l'étudiant, ou null s'il n'en a pas.
     *
     * @param  array<int, int>  $numeros
     * @param  Collection<int, int>  $tachesParGroupe
     * @return array<string, mixed>|null
     */
    private function detailsGroupe(?Groupe $groupe, array $numeros, Collection $tachesParGroupe): ?array
    {
        return $groupe === null ? null : [
            ...$groupe->only('id', 'classe_id'),
            'numero' => $numeros[$groupe->id] ?? null,
            'membres' => $groupe->membres->map(fn (User $membre) => $membre->only('id', 'prenom', 'nom'))->values(),
            'temoin' => $groupe->temoin?->only('prenom', 'nom'),
            'taches_a_faire' => (int) ($tachesParGroupe[$groupe->id] ?? 0),
        ];
    }
}
