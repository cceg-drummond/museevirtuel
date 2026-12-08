<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\ReferencesEtudiantProps;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page Mes références de l'étudiant.
 */
class ReferencesEtudiantController extends Controller
{
    /**
     * Affiche les références personnelles de l'étudiant connecté et sa configuration Zotero.
     */
    public function __invoke(ReferencesEtudiantProps $referencesEtudiantProps): Response
    {
        return Inertia::render('Etudiant/References/Index', $referencesEtudiantProps->pourEtudiant(auth()->user()));
    }
}
