<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\ListeConversationsGroupes;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page Échanges de l'étudiant.
 */
class EchangesEtudiantController extends Controller
{
    /**
     * Affiche les conversations de ses groupes avec leur aîné.
     */
    public function __invoke(ListeConversationsGroupes $listeConversationsGroupes): Response
    {
        return Inertia::render('Etudiant/Echanges/Index', [
            'conversations' => $listeConversationsGroupes->pourEtudiant(auth()->user()),
        ]);
    }
}
