<?php

namespace App\Services;

use App\Enums\StatutProjetRecherche;
use App\Models\Cours;
use App\Models\EcheancierEtape;
use App\Models\GroupeTache;
use App\Models\ProjetRecherche;
use App\Models\ProjetVoteRemise;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Construit la liste « À faire » du tableau de bord étudiant.
 */
class ListeAFaireEtudiant
{
    private const ETAPES_PAR_COURS = 3;

    /**
     * Retourne les projets en retard, les votes de remise attendus, les tâches assignées puis les étapes d'échéancier.
     *
     * @param  Collection<int, Cours>  $cours
     * @param  Collection<int, ProjetRecherche>  $projetsOuverts
     * @return list<array<string, mixed>>
     */
    public function pourEtudiant(User $user, Collection $cours, Collection $projetsOuverts): array
    {
        return [
            ...$this->retards($projetsOuverts),
            ...$this->votesAttendus($user, $projetsOuverts),
            ...$this->taches($user, $projetsOuverts),
            ...$this->etapes($user, $cours),
        ];
    }

    /**
     * Retourne les projets dont la date de remise est passée.
     *
     * @param  Collection<int, ProjetRecherche>  $projets
     * @return list<array<string, mixed>>
     */
    private function retards(Collection $projets): array
    {
        return $projets
            ->filter(fn (ProjetRecherche $projet) => $projet->statutActuel() === StatutProjetRecherche::EnRetard)
            ->map(fn (ProjetRecherche $projet) => $this->elementProjet('retard', "retard-{$projet->id}", $projet, [
                'date' => $projet->dateRemiseEffective()?->toIso8601String(),
            ]))
            ->values()
            ->all();
    }

    /**
     * Retourne les projets dont un membre a lancé le vote de remise sans que l'étudiant ait voté pour.
     *
     * @param  Collection<int, ProjetRecherche>  $projets
     * @return list<array<string, mixed>>
     */
    private function votesAttendus(User $user, Collection $projets): array
    {
        return $projets
            ->filter(fn (ProjetRecherche $projet) => $projet->votes->contains('vote', true)
                && ! $projet->votes->contains(fn (ProjetVoteRemise $vote) => $vote->user_id === $user->id && $vote->vote))
            ->map(fn (ProjetRecherche $projet) => $this->elementProjet('vote', "vote-{$projet->id}", $projet, [
                'votes_pour' => $projet->votes->where('vote', true)->count(),
                'membres' => $projet->groupe->membres_count,
            ]))
            ->values()
            ->all();
    }

    /**
     * Retourne les tâches de groupe assignées à l'étudiant et non terminées, pour ses projets ouverts.
     *
     * @param  Collection<int, ProjetRecherche>  $projets
     * @return list<array<string, mixed>>
     */
    private function taches(User $user, Collection $projets): array
    {
        $projetsParCle = $projets->keyBy(fn (ProjetRecherche $projet) => "{$projet->groupe_id}-{$projet->type_projet_id}");

        return GroupeTache::where('assigne_a', $user->id)
            ->whereNull('completed_at')
            ->whereIn('groupe_id', $projets->pluck('groupe_id')->unique())
            ->with('tache:id,type_projet_id,titre')
            ->get()
            ->filter(fn (GroupeTache $tache) => $projetsParCle->has("{$tache->groupe_id}-{$tache->tache->type_projet_id}"))
            ->map(fn (GroupeTache $tache) => $this->elementProjet(
                'tache',
                "tache-{$tache->id}",
                $projetsParCle->get("{$tache->groupe_id}-{$tache->tache->type_projet_id}"),
                ['titre' => $tache->tache->titre],
            ))
            ->values()
            ->all();
    }

    /**
     * Retourne les premières étapes d'échéancier non cochées de chaque cours.
     *
     * @param  Collection<int, Cours>  $cours
     * @return list<array<string, mixed>>
     */
    private function etapes(User $user, Collection $cours): array
    {
        $coursParId = $cours->keyBy('id');

        return EcheancierEtape::whereIn('cours_id', $coursParId->keys())
            ->nonCocheesPar($user)
            ->orderBy('semaine')
            ->orderBy('ordre')
            ->get()
            ->groupBy('cours_id')
            ->flatMap(fn (Collection $etapes) => $etapes->take(self::ETAPES_PAR_COURS))
            ->map(fn (EcheancierEtape $etape) => [
                'type' => 'etape',
                'cle' => "etape-{$etape->id}",
                'cours' => $coursParId->get($etape->cours_id)->only('id', 'code'),
                'etape_id' => $etape->id,
                'semaine' => $etape->semaine,
                'titre' => $etape->etape,
            ])
            ->values()
            ->all();
    }

    /**
     * Construit un élément lié à un projet, avec de quoi construire son URL.
     *
     * @param  array<string, mixed>  $details
     * @return array<string, mixed>
     */
    private function elementProjet(string $type, string $cle, ProjetRecherche $projet, array $details): array
    {
        return [
            'type' => $type,
            'cle' => $cle,
            'cours' => $projet->groupe->classe->cours->only('id', 'code'),
            'classe_id' => $projet->groupe->classe_id,
            'groupe_id' => $projet->groupe_id,
            'type_projet_id' => $projet->type_projet_id,
            'projet' => $projet->titre_projet ?? $projet->typeProjet->nom,
            ...$details,
        ];
    }
}
