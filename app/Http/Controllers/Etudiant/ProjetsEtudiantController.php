<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Cours;
use App\Services\ProjetsEtudiant;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gestion des projets d'un étudiant : ses cours, puis les projets de chacun.
 */
class ProjetsEtudiantController extends Controller
{
    /**
     * Affiche une carte par cours de l'étudiant connecté.
     */
    public function index(ProjetsEtudiant $projetsEtudiant): Response
    {
        return Inertia::render('Etudiant/Projets/Index', [
            'cours' => $projetsEtudiant->cartesPourEtudiant(auth()->user()),
        ]);
    }

    /**
     * Affiche les projets d'un cours pour le groupe de l'étudiant connecté.
     */
    public function show(
        Cours $cours,
        ProjetsEtudiant $projetsEtudiant,
    ): Response {
        $this->authorize('consulterProjets', $cours);

        return Inertia::render('Etudiant/Projets/Show', $projetsEtudiant->pourCours(auth()->user(), $cours));
    }
}
