<?php

namespace App\Services;

use App\Models\Groupe;
use App\Models\ProjetRecherche;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Charge les projets que l'étudiant peut encore remettre.
 */
class ProjetsOuvertsEtudiant
{
    /**
     * Retourne les projets non remis et accessibles des groupes de l'étudiant dans les cours donnés.
     *
     * @param  Collection<int, int>  $coursIds
     * @return Collection<int, ProjetRecherche>
     */
    public function pourEtudiant(User $user, Collection $coursIds): Collection
    {
        return $user->groupesMembre()
            ->whereHas('classe', fn ($q) => $q->whereIn('cours_id', $coursIds))
            ->with([
                'classe.cours:id,code,nom_cours',
                'temoin:id,prenom,nom',
                'projets' => fn ($q) => $q->whereNull('remis_le')->with(['typeProjet.classes', 'votes']),
            ])
            ->withCount('membres')
            ->get()
            ->flatMap(fn (Groupe $groupe) => $groupe->projets->each->setRelation('groupe', $groupe))
            ->filter(fn (ProjetRecherche $projet) => $this->estAccessible($projet))
            ->values();
    }

    /**
     * Indique si l'enseignant a rendu le type de projet accessible à la classe du groupe.
     */
    private function estAccessible(ProjetRecherche $projet): bool
    {
        return $projet->typeProjet->accessible
            || $projet->typeProjet->classes->contains('id', $projet->groupe->classe_id);
    }
}
