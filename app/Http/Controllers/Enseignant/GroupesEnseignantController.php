<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Models\Thematique;
use App\Services\GroupeService;
use App\Services\ListeGroupesEnseignant;
use App\Services\OptionsCoursEnseignant;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page Groupes de l'enseignant : tous les groupes de ses cours.
 *
 * Contrôleur à action unique, car GroupeController::index redirige déjà vers la création de groupe.
 */
class GroupesEnseignantController extends Controller
{
    /**
     * Affiche la liste des groupes de tous les cours de l'enseignant connecté, avec les choix du formulaire de création.
     */
    public function __invoke(
        ListeGroupesEnseignant $listeGroupesEnseignant,
        OptionsCoursEnseignant $optionsCoursEnseignant,
        GroupeService $groupeService,
    ): Response {
        $user = auth()->user();

        return Inertia::render('Enseignant/Groupes/Index', [
            'groupes' => $listeGroupesEnseignant->pour($user),
            'cours' => $optionsCoursEnseignant->ObtenirCoursAvecEtudiantsDisponiblesParEnseignant($user),
            'thematiques' => Thematique::visiblesPar($user)->orderBy('nom')->get(['id', 'nom', 'periode_historique']),
            'temoins' => $groupeService->temoinsAssignables(),
        ]);
    }
}
