<?php

namespace App\Actions;

use App\Models\Classe;
use App\Models\Cours;

/**
 * Action qui crée une classe (section) dans un cours.
 */
class CreerClasse
{
    /**
     * Crée la classe avec le code du cours.
     *
     * @param  array<string, mixed>  $donnees
     */
    public function execute(Cours $cours, array $donnees): Classe
    {
        return Classe::create(array_merge(
            ['cours_id' => $cours->id, 'code' => $cours->code],
            array_filter($donnees, fn ($valeur) => $valeur !== null)
        ));
    }
}
