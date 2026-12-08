<?php

namespace App\Policies;

use App\Models\Cours;
use App\Models\User;

class CoursPolicy
{
    /**
     * Détermine si l'utilisateur peut consulter le cours.
     */
    public function view(User $user, Cours $cours): bool
    {
        return $user->isAdmin() || ($user->isEnseignant() && $cours->enseignant_id === $user->id);
    }

    /**
     * Détermine si l'utilisateur peut télécharger ou afficher les documents du cours.
     *
     * Plus large que view() : les étudiants inscrits à une classe du cours y ont aussi accès.
     */
    public function viewDocuments(User $user, Cours $cours): bool
    {
        return $this->view($user, $cours) || $this->estEtudiantInscrit($user, $cours);
    }

    /**
     * Détermine si l'étudiant peut consulter son échéancier du cours.
     */
    public function consulterEcheancier(User $user, Cours $cours): bool
    {
        return $this->estEtudiantInscrit($user, $cours);
    }

    /**
     * Détermine si l'étudiant peut consulter ses projets du cours.
     */
    public function consulterProjets(User $user, Cours $cours): bool
    {
        return $this->estEtudiantInscrit($user, $cours);
    }

    /**
     * Indique si l'utilisateur est un étudiant inscrit à une classe du cours.
     */
    private function estEtudiantInscrit(User $user, Cours $cours): bool
    {
        return $user->isEtudiant() && $cours->classes()
            ->whereHas('etudiants', fn ($query) => $query->where('users.id', $user->id))
            ->exists();
    }

    /**
     * Détermine si l'utilisateur peut modifier le cours ou gérer ses étudiants.
     */
    public function update(User $user, Cours $cours): bool
    {
        return $user->isAdmin() || ($user->isEnseignant() && $cours->enseignant_id === $user->id);
    }

    /**
     * Détermine si l'utilisateur peut supprimer le cours.
     */
    public function delete(User $user, Cours $cours): bool
    {
        return $user->isAdmin() || ($user->isEnseignant() && $cours->enseignant_id === $user->id);
    }
}
