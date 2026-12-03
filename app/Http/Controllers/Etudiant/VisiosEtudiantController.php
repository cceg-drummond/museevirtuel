<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\ListeVisiosEtudiant;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page Visioconférences de l'étudiant.
 */
class VisiosEtudiantController extends Controller
{
    /**
     * Affiche les visios à venir et passées de ses cours.
     */
    public function __invoke(ListeVisiosEtudiant $listeVisiosEtudiant): Response
    {
        return Inertia::render('Etudiant/Visios/Index', [
            'visios' => $listeVisiosEtudiant->obtenirVisios(auth()->user()),
        ]);
    }
}
