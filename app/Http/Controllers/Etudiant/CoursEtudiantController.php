<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\ListeCoursEtudiant;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page Mes cours de l'étudiant.
 */
class CoursEtudiantController extends Controller
{
    /**
     * Affiche les cours de l'étudiant connecté.
     */
    public function __invoke(ListeCoursEtudiant $listeCoursEtudiant): Response
    {
        return Inertia::render('Etudiant/Cours/Index', [
            'cours' => $listeCoursEtudiant->pourEtudiant(auth()->user()),
        ]);
    }
}
