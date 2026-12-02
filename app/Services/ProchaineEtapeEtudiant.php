<?php

namespace App\Services;

use App\Models\EcheancierEtape;
use App\Models\Groupe;
use App\Models\ProjetRecherche;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Détermine la prochaine chose à faire pour un étudiant.
 */
class ProchaineEtapeEtudiant
{
    /**
     * Retourne le projet non remis le plus urgent de l'étudiant, avec sa prochaine étape d'échéancier.
     *
     * @param  Collection<int, int>  $coursIds
     * @return array<string, mixed>|null
     */
    public function pourEtudiant(User $user, Collection $coursIds): ?array
    {
        $projet = $this->projetLePlusUrgent($user, $coursIds);

        return $projet === null ? null : $this->presenter($user, $projet);
    }

    /**
     * Retourne le projet non remis et accessible dont la date de remise est la plus proche.
     *
     * @param  Collection<int, int>  $coursIds
     */
    private function projetLePlusUrgent(User $user, Collection $coursIds): ?ProjetRecherche
    {
        return $user->groupesMembre()
            ->whereHas('classe', fn ($q) => $q->whereIn('cours_id', $coursIds))
            ->with([
                'classe.cours:id,code,nom_cours',
                'temoin:id,prenom,nom',
                'projets' => fn ($q) => $q->whereNull('remis_le')->with('typeProjet.classes'),
            ])
            ->get()
            ->flatMap(fn (Groupe $groupe) => $groupe->projets->each->setRelation('groupe', $groupe))
            ->filter(fn (ProjetRecherche $projet) => $this->estAccessible($projet))
            ->sortBy(fn (ProjetRecherche $projet) => $this->dateRemise($projet)?->getTimestamp() ?? PHP_INT_MAX)
            ->first();
    }

    /**
     * Indique si l'enseignant a rendu le type de projet accessible à la classe du groupe.
     */
    private function estAccessible(ProjetRecherche $projet): bool
    {
        return $projet->typeProjet->accessible
            || $projet->typeProjet->classes->contains('id', $projet->groupe->classe_id);
    }

    /**
     * Retourne la date de remise effective du projet.
     */
    private function dateRemise(ProjetRecherche $projet): ?CarbonInterface
    {
        return $projet->typeProjet->date_remise ?? $projet->date_remise;
    }

    /**
     * Construit les données de l'encadré « Prochaine étape ».
     *
     * @return array<string, mixed>
     */
    private function presenter(User $user, ProjetRecherche $projet): array
    {
        $groupe = $projet->groupe;

        return [
            'titre' => $projet->titre_projet,
            'type_projet' => $projet->typeProjet->only('id', 'nom'),
            'date_remise' => $this->dateRemise($projet)?->toIso8601String(),
            'statut' => $projet->statutActuel()->value,
            'cours' => $groupe->classe->cours->only('id', 'code', 'nom_cours'),
            'classe_id' => $groupe->classe_id,
            'groupe_id' => $groupe->id,
            'temoin' => $groupe->temoin?->only('prenom', 'nom'),
            'etape' => $this->etapeSuivante($user, $groupe->classe->cours_id)?->only('semaine', 'etape'),
        ];
    }

    /**
     * Retourne la première étape de l'échéancier du cours que l'étudiant n'a pas cochée.
     */
    private function etapeSuivante(User $user, int $coursId): ?EcheancierEtape
    {
        return EcheancierEtape::where('cours_id', $coursId)
            ->whereDoesntHave('etudiantProgress', fn ($q) => $q->where('user_id', $user->id)->where('is_done', true))
            ->orderBy('semaine')
            ->orderBy('ordre')
            ->first();
    }
}
