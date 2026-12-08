<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Cours;
use App\Services\EcheancierEtudiant;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controleur de l'échéancier de l'étudiant.
 */
class EcheancierEtudiantController extends Controller
{
    /**
     * Affiche une carte par cours de l'étudiant connecté.
     */
    public function index(EcheancierEtudiant $echeancierEtudiant): Response
    {
        return Inertia::render('Etudiant/Echeancier/Index', [
            'cours' => $echeancierEtudiant->cartesPourEtudiant(auth()->user()),
        ]);
    }

    /**
     * Affiche l'échéancier d'un cours de l'étudiant connecté.
     */
    public function show(
        Cours $cours,
        EcheancierEtudiant $echeancierEtudiant,
    ): Response {
        $this->authorize('consulterEcheancier', $cours);

        return Inertia::render('Etudiant/Echeancier/Show', $echeancierEtudiant->pourCours(auth()->user(), $cours));
    }
}
