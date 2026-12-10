<?php

namespace App\Actions;

use App\Models\Cours;
use App\Models\Groupe;
use App\Models\User;
use App\Models\VisioConference;
use Illuminate\Support\Str;

/**
 * Action qui planifie une visioconférence dans un cours, pour tout le cours ou pour un groupe.
 */
class PlanifierVisioConference
{
    /**
     * Crée la visioconférence avec sa salle Jitsi.
     *
     * @param  array{titre: string, scheduled_at?: string|null}  $donnees
     */
    public function execute(Cours $cours, ?Groupe $groupe, User $animateur, array $donnees): VisioConference
    {
        $room = str_pad((string) $cours->id, 4, '0', STR_PAD_LEFT).'-'.Str::random(8);

        return $cours->visioConferences()->create([
            'animateur_id' => $animateur->id,
            'groupe_id' => $groupe?->id,
            'jitsi_room' => $room,
            'titre' => $donnees['titre'],
            'scheduled_at' => $donnees['scheduled_at'] ?? null,
        ]);
    }
}
