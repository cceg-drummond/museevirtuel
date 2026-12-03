<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\ListeGroupesEtudiant;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page Mes groupes de l'étudiant.
 */
class GroupesEtudiantController extends Controller
{
    /**
     * Affiche le groupe de l'étudiant connecté dans chacun de ses cours.
     */
    public function __invoke(ListeGroupesEtudiant $listeGroupesEtudiant): Response
    {
        return Inertia::render('Etudiant/Groupes/Index', [
            'cours' => $listeGroupesEtudiant->pourEtudiant(auth()->user()),
        ]);
    }
}
