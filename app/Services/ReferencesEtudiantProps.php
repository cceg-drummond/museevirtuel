<?php

namespace App\Services;

use App\Models\EtudiantReference;
use App\Models\User;

/**
 * Construit les props de la page Mes références de l'étudiant.
 */
class ReferencesEtudiantProps
{
    /**
     * Retourne les références personnelles de l'étudiant et l'état de sa configuration Zotero.
     *
     * @return array<string, mixed>
     */
    public function pourEtudiant(User $user): array
    {
        return [
            'references' => $user->etudiantReferences()->get()->map(fn (EtudiantReference $reference) => [
                ...$reference->only('id', 'titre', 'auteurs', 'annee', 'type_source',
                    'url', 'doi', 'publication', 'ordre'),
                'est_depuis_zotero' => $reference->estDepuisZotero(),
            ]),
            'zoteroConfig' => [
                'configure' => $user->zoteroCredential !== null,
                'synchronise_le' => $user->zoteroCredential?->synchronise_le?->toIso8601String(),
            ],
        ];
    }
}
