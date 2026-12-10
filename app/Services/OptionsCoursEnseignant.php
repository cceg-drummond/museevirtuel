<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        $cours = $this->requeteCours($user)->get(['id', 'nom_cours', 'code', 'groupe']);

        return $cours->map(fn (Cours $cours) => $this->construireOption($cours))->values();
    }

    /**
     * Retourne les cours de l'enseignant triés par nom, avec leurs classes et les groupes numérotés de chaque classe.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ObtenirCoursAvecGroupesParEnseignant(User $user): Collection
    {
        $cours = $this->requeteCours($user)
            ->with(['classes.groupes' => fn ($q) => $q->orderBy('id')->select('id', 'classe_id')])
            ->get(['id', 'nom_cours', 'code', 'groupe']);

        $numeros = Groupe::numerosParClasses($cours->flatMap->classes->pluck('id'));

        return $cours->map(fn (Cours $cours) => $this->construireOptionAvecGroupes($cours, $numeros))->values();
    }

    /**
     * Retourne les cours de l'enseignant triés par nom, avec leurs classes et les étudiants de chaque classe qui n'ont pas encore de groupe.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ObtenirCoursAvecEtudiantsDisponiblesParEnseignant(User $user): Collection
    {
        $cours = $this->requeteCours($user)
            ->with([
                'classes.etudiants' => fn ($q) => $q->orderBy('nom')->orderBy('prenom')->select('users.id', 'prenom', 'nom'),
                'classes.groupes.membres:id',
            ])
            ->get(['id', 'nom_cours', 'code', 'groupe']);

        return $cours->map(fn (Cours $cours) => $this->construireOptionAvecEtudiants($cours))->values();
    }

    /**
     * Prépare la requête des cours de l'enseignant avec leurs classes triées par numéro.
     */
    private function requeteCours(User $user): HasMany
    {
        return $user->cours()
            ->with(['classes' => fn ($q) => $q->orderBy('numero')->select('id', 'cours_id', 'numero', 'nom')])
            ->orderBy('nom_cours');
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

    /**
     * Construit l'option d'un cours avec ses classes et leurs groupes.
     *
     * @param  array<int, int>  $numeros
     * @return array<string, mixed>
     */
    private function construireOptionAvecGroupes(Cours $cours, array $numeros): array
    {
        return array_merge($this->construireOption($cours), [
            'classes' => $cours->classes->map(fn (Classe $classe) => $this->construireClasseAvecGroupes($classe, $numeros))->values(),
        ]);
    }

    /**
     * Construit l'option d'un cours avec ses classes et leurs étudiants sans groupe.
     *
     * @return array<string, mixed>
     */
    private function construireOptionAvecEtudiants(Cours $cours): array
    {
        return array_merge($this->construireOption($cours), [
            'classes' => $cours->classes->map(fn (Classe $classe) => $this->construireClasseAvecEtudiants($classe))->values(),
        ]);
    }

    /**
     * Construit une classe avec ses étudiants qui n'ont pas encore de groupe.
     *
     * @return array<string, mixed>
     */
    private function construireClasseAvecEtudiants(Classe $classe): array
    {
        $dejaGroupes = $classe->groupes->flatMap(fn (Groupe $groupe) => $groupe->membres->pluck('id'))->all();

        return array_merge($classe->only('id', 'numero', 'nom'), [
            'etudiants' => $classe->etudiants
                ->reject(fn (User $etudiant) => in_array($etudiant->id, $dejaGroupes, true))
                ->map(fn (User $etudiant) => $etudiant->only('id', 'prenom', 'nom'))
                ->values(),
        ]);
    }

    /**
     * Construit une classe avec ses groupes numérotés.
     *
     * @param  array<int, int>  $numeros
     * @return array<string, mixed>
     */
    private function construireClasseAvecGroupes(Classe $classe, array $numeros): array
    {
        return array_merge($classe->only('id', 'numero', 'nom'), [
            'groupes' => $classe->groupes->map(fn (Groupe $groupe) => ['id' => $groupe->id, 'numero' => $numeros[$groupe->id]])->values(),
        ]);
    }
}
