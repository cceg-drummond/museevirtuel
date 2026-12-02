<?php

namespace App\Services;

use App\Models\EcheancierEtape;
use App\Models\ProjetRecherche;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Détermine la prochaine chose à faire pour un étudiant.
 */
class ProchaineEtapeEtudiant
{
    /**
     * Retourne le projet ouvert le plus urgent de l'étudiant, avec sa prochaine étape d'échéancier.
     *
     * @param  Collection<int, ProjetRecherche>  $projetsOuverts
     * @return array<string, mixed>|null
     */
    public function pourEtudiant(User $user, Collection $projetsOuverts): ?array
    {
        $projet = $projetsOuverts
            ->sortBy(fn (ProjetRecherche $projet) => $projet->dateRemiseEffective()?->getTimestamp() ?? PHP_INT_MAX)
            ->first();

        return $projet === null ? null : $this->presenter($user, $projet);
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
            'date_remise' => $projet->dateRemiseEffective()?->toIso8601String(),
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
            ->nonCocheesPar($user)
            ->orderBy('semaine')
            ->orderBy('ordre')
            ->first();
    }
}
