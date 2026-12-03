<?php

namespace App\Services;

use App\Models\Cours;
use App\Models\EcheancierEtape;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Charge l'échéancier des cours d'un étudiant avec sa progression personnelle.
 */
class EcheancierEtudiant
{
    /**
     * Retourne une carte par cours non verrouillé de l'étudiant, avec le nombre d'étapes cochées.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function cartesPourEtudiant(User $user): Collection
    {
        return $user->coursInscrits()
            ->where('is_verrouille', false)
            ->withCount([
                'echeancierEtapes as etapes_count',
                'echeancierEtapes as etapes_faites_count' => fn ($q) => $q->cocheesPar($user),
            ])
            ->orderBy('nom_cours')
            ->get()
            ->map(fn (Cours $cours) => $cours->only('id', 'nom_cours', 'code', 'groupe', 'etapes_count', 'etapes_faites_count'));
    }

    /**
     * Retourne l'échéancier d'un cours avec la progression de l'étudiant.
     *
     * @return array<string, mixed>
     */
    public function pourCours(User $user, Cours $cours): array
    {
        return [
            'cours' => $cours->only('id', 'nom_cours', 'code', 'groupe'),
            'etapes' => $this->etapesParCours($user, collect([$cours->id]))->get($cours->id, collect()),
        ];
    }

    /**
     * Retourne les étapes des cours donnés, groupées par cours, en indiquant celles que l'étudiant a cochées.
     *
     * @param  Collection<int, int>  $coursIds
     * @return Collection<int, Collection<int, array<string, mixed>>>
     */
    public function etapesParCours(User $user, Collection $coursIds): Collection
    {
        return EcheancierEtape::whereIn('cours_id', $coursIds)
            ->withExists(['etudiantProgress as etudiant_done' => fn ($q) => $q->where('user_id', $user->id)->where('is_done', true)])
            ->orderBy('semaine')
            ->orderBy('ordre')
            ->get()
            ->groupBy('cours_id')
            ->map(fn (Collection $etapes) => $etapes->map(fn (EcheancierEtape $etape) => $this->presenter($etape))->values());
    }

    /**
     * Construit les données d'une étape.
     *
     * @return array<string, mixed>
     */
    private function presenter(EcheancierEtape $etape): array
    {
        return [
            ...$etape->only('id', 'semaine', 'etape', 'is_done', 'ordre'),
            'etudiant_done' => (bool) $etape->etudiant_done,
        ];
    }
}
