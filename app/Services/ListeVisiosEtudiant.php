<?php

namespace App\Services;

use App\Http\Resources\VisioConferenceResource;
use App\Models\User;
use App\Models\VisioConference;

/**
 * Liste les visioconférences des cours d'un étudiant.
 */
readonly class ListeVisiosEtudiant
{
    /**
     * Retourne les visios de ses cours non verrouillés ouvertes à tout le cours ou à son groupe, de la plus récente à la plus ancienne.
     *
     * @return array<int, mixed>
     */
    public function obtenirVisios(User $user): array
    {
        $coursIds = $user->coursInscrits()->where('is_verrouille', false)->pluck('id');

        return VisioConference::visiblesPourEtudiant($user, $coursIds)
            ->with(['cours:id,nom_cours,code,groupe', 'groupe', 'animateur:id,prenom,nom'])
            ->orderByDesc('scheduled_at')
            ->get()
            ->pipe(fn ($visios) => VisioConferenceResource::collection($visios)->resolve());
    }
}
