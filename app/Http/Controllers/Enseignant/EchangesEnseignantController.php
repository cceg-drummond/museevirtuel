<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Services\ListeConversationsGroupes;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page Échanges de l'enseignant : les conversations groupe-aîné de ses cours.
 */
class EchangesEnseignantController extends Controller
{
    /**
     * Affiche la liste des conversations de l'enseignant connecté.
     */
    public function __invoke(ListeConversationsGroupes $listeConversationsGroupes): Response
    {
        return Inertia::render('Enseignant/Echanges/Index', [
            'conversations' => $listeConversationsGroupes->pourEnseignant(auth()->user()),
        ]);
    }
}
