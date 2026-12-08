<?php

namespace App\Http\Controllers\Cours;

use App\Http\Controllers\Controller;
use App\Services\TableauBordEtudiantProps;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord de l'étudiant.
 */
class TableauBordEtudiantController extends Controller
{
    /**
     * Affiche la prochaine étape, la liste à faire, les projets et les prochaines visios de l'étudiant authentifié.
     */
    public function __invoke(TableauBordEtudiantProps $tableauBordEtudiantProps): Response
    {
        return Inertia::render('Cours/Index', $tableauBordEtudiantProps->pourEtudiant(auth()->user()));
    }
}
