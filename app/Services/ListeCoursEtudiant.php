<?php

namespace App\Services;

use App\Models\Cours;
use App\Models\EcheancierEtape;
use App\Models\Groupe;
use App\Models\ProjetRecherche;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Construit les cartes de la page Mes cours de l'étudiant.
 */
class ListeCoursEtudiant
{
    /**
     * Retourne les cours non verrouillés de l'étudiant avec sa classe, son groupe, ses projets et l'avancement de l'échéancier.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function pourEtudiant(User $user): Collection
    {
        $cours = $user->coursInscrits()
            ->where('is_verrouille', false)
            ->with('enseignant:id,prenom,nom')
            ->orderBy('nom_cours')
            ->get();

        $classesParCours = $user->classesInscrites()
            ->whereIn('classes.cours_id', $cours->pluck('id'))
            ->get(['classes.id', 'classes.cours_id'])
            ->keyBy('cours_id');
        $groupesParCours = $this->groupesParCours($user, $cours->pluck('id'));
        $numeros = Groupe::numerosParClasses($groupesParCours->pluck('classe_id'));
        $etapesParCours = $this->etapesParCours($user, $cours->pluck('id'));

        return $cours->map(fn (Cours $c) => $this->carte(
            $c,
            $classesParCours->get($c->id)?->id,
            $groupesParCours->get($c->id),
            $numeros,
            $etapesParCours->get($c->id, collect()),
        ));
    }

    /**
     * Retourne le groupe de l'étudiant dans chaque cours, avec son témoin et ses projets.
     *
     * @param  Collection<int, int>  $coursIds
     * @return Collection<int, Groupe>
     */
    private function groupesParCours(User $user, Collection $coursIds): Collection
    {
        return $user->groupesMembre()
            ->whereHas('classe', fn ($q) => $q->whereIn('cours_id', $coursIds))
            ->with(['classe:id,cours_id', 'temoin:id,prenom,nom', 'projets.typeProjet.classes'])
            ->orderBy('groupes.id')
            ->get()
            ->unique(fn (Groupe $groupe) => $groupe->classe->cours_id)
            ->keyBy(fn (Groupe $groupe) => $groupe->classe->cours_id);
    }

    /**
     * Retourne les étapes d'échéancier de chaque cours, en indiquant celles que l'étudiant a cochées.
     *
     * @param  Collection<int, int>  $coursIds
     * @return Collection<int, Collection<int, EcheancierEtape>>
     */
    private function etapesParCours(User $user, Collection $coursIds): Collection
    {
        return EcheancierEtape::whereIn('cours_id', $coursIds)
            ->withExists(['etudiantProgress as est_cochee' => fn ($q) => $q->where('user_id', $user->id)->where('is_done', true)])
            ->get(['id', 'cours_id'])
            ->groupBy('cours_id');
    }

    /**
     * Construit la carte d'un cours.
     *
     * @param  array<int, int>  $numeros
     * @param  Collection<int, EcheancierEtape>  $etapes
     * @return array<string, mixed>
     */
    private function carte(
        Cours $cours, ?int $classeId,
        ?Groupe $groupe, array $numeros,
        Collection $etapes): array
    {
        return [
            ...$cours->only('id', 'nom_cours', 'code', 'groupe'),
            'enseignant' => $cours->enseignant->only('prenom', 'nom'),
            'classe_id' => $classeId,
            'mon_groupe' => $groupe ? ['id' => $groupe->id, 'numero' => $numeros[$groupe->id] ?? null] : null,
            'temoin' => $groupe?->temoin?->only('prenom', 'nom'),
            'projets' => $groupe ? $this->projetsAccessibles($groupe) : [],
            'echeancier' => ['faites' => $etapes->where('est_cochee', true)->count(), 'total' => $etapes->count()],
        ];
    }

    /**
     * Retourne le nom des projets du groupe que l'enseignant a rendus accessibles à sa classe.
     *
     * @return list<string>
     */
    private function projetsAccessibles(Groupe $groupe): array
    {
        return $groupe->projets
            ->filter(fn (ProjetRecherche $projet) => $projet->typeProjet->isAccessiblePour($groupe->classe))
            ->map(fn (ProjetRecherche $projet) => $projet->titre_projet ?? $projet->typeProjet->nom)
            ->values()
            ->all();
    }
}
