<?php

namespace App\Services;

use App\Models\Cours;
use App\Models\Groupe;
use App\Models\TypeProjet;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Construit les pages Mes projets de l'étudiant : ses cours, puis les projets de chacun.
 */
class ProjetsEtudiant
{
    /**
     * Crée le service.
     */
    public function __construct(
        private readonly ProjetRechercheIndexProps $projetRechercheIndexProps,
    ) {}

    /**
     * Retourne une carte par cours non verrouillé de l'étudiant, avec le nombre de projets disponibles.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function cartesPourEtudiant(User $user): Collection
    {
        $cours = $user->coursInscrits()
            ->where('is_verrouille', false)
            ->with('typesProjets.classes')
            ->orderBy('nom_cours')
            ->get();
        $groupesParCours = $user->groupesMembre()
            ->whereHas('classe', fn ($q) => $q->whereIn('cours_id', $cours->pluck('id')))
            ->with('classe:id,cours_id')
            ->orderBy('groupes.id')
            ->get()
            ->unique(fn (Groupe $groupe) => $groupe->classe->cours_id)
            ->keyBy(fn (Groupe $groupe) => $groupe->classe->cours_id);

        return $cours->map(fn (Cours $c) => [
            ...$c->only('id', 'nom_cours', 'code', 'groupe'),
            'projets_count' => $this->nombreProjetsDisponibles($c, $groupesParCours->get($c->id)),
        ]);
    }

    /**
     * Retourne les projets du cours pour le groupe de l'étudiant ; sans groupe, les projets publiés pour tous, en lecture seule.
     *
     * @return array<string, mixed>
     */
    public function pourCours(User $user, Cours $cours): array
    {
        $groupe = $user->groupesMembre()
            ->whereHas('classe', fn ($q) => $q->where('cours_id', $cours->id))
            ->with(['classe', 'membres'])
            ->orderBy('groupes.id')
            ->first();

        return [
            'cours' => $cours->only('id', 'nom_cours', 'code', 'groupe'),
            'groupe' => $groupe ? [...$groupe->only('id', 'classe_id'), 'numero' => $groupe->numero] : null,
            'projets' => $groupe
                ? $this->projetRechercheIndexProps->pourGroupe($cours, $groupe->classe, $groupe, $user, false)['projets']
                : [],
            'projetsPublics' => $groupe ? [] : $this->projetsPublics($cours),
        ];
    }

    /**
     * Retourne les types de projets du cours publiés pour tous les étudiants.
     *
     * @return list<array<string, mixed>>
     */
    private function projetsPublics(Cours $cours): array
    {
        return $cours->typesProjets()
            ->where('accessible', true)
            ->get(['id', 'nom', 'description', 'type'])
            ->map(fn (TypeProjet $typeProjet) => $typeProjet->only('id', 'nom', 'description', 'type'))
            ->all();
    }

    /**
     * Compte les types de projets disponibles au groupe de l'étudiant ; sans groupe, seulement ceux publiés pour tous.
     */
    private function nombreProjetsDisponibles(Cours $cours, ?Groupe $groupe): int
    {
        return $cours->typesProjets
            ->filter(fn (TypeProjet $typeProjet) => $groupe
                ? $typeProjet->isAccessiblePour($groupe->classe)
                : $typeProjet->accessible)
            ->count();
    }
}
