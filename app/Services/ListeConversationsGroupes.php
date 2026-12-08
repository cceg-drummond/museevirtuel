<?php

namespace App\Services;

use App\Models\Groupe;
use App\Models\GroupeEchange;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Liste les conversations groupe-aîné visibles par un enseignant ou un étudiant.
 */
readonly class ListeConversationsGroupes
{
    /**
     * Retourne les conversations des groupes des cours de l'enseignant, jumelés à un aîné ou ayant des messages.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function pourEnseignant(User $user): Collection
    {
        return $this->conversations(
            Groupe::whereHas('classe.cours', fn ($q) => $q->where('enseignant_id', $user->id))
        );
    }

    /**
     * Retourne les conversations des groupes de l'étudiant dans ses cours non verrouillés.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function pourEtudiant(User $user): Collection
    {
        return $this->conversations(
            Groupe::whereHas('membres', fn ($q) => $q->where('users.id', $user->id))
                ->whereHas('classe.cours', fn ($q) => $q->where('is_verrouille', false))
        );
    }

    /**
     * Construit les conversations des groupes donnés, la plus récemment active d'abord.
     *
     * @param  Builder<Groupe>  $groupes
     * @return Collection<int, array<string, mixed>>
     */
    private function conversations(Builder $groupes): Collection
    {
        $groupes = $groupes
            ->where(fn ($q) => $q->whereNotNull('personne_agee_id')->orWhereHas('echanges'))
            ->with([
                'classe:id,cours_id,numero,nom',
                'classe.cours:id,nom_cours,code,groupe',
                'temoin:id,prenom,nom',
                'echanges' => fn ($q) => $q->reorder()->latest()->limit(1)->with('auteur:id,prenom,nom'),
            ])
            ->withCount('echanges')
            ->get();

        $numeros = Groupe::numerosParClasses($groupes->pluck('classe_id'));

        return $groupes
            ->sortByDesc(fn (Groupe $groupe) => $groupe->echanges->first()?->created_at?->timestamp ?? 0)
            ->map(fn (Groupe $groupe) => $this->conversation($groupe, $numeros[$groupe->id]))
            ->values();
    }

    /**
     * Construit la conversation d'un groupe.
     *
     * @return array<string, mixed>
     */
    private function conversation(Groupe $groupe, int $numero): array
    {
        return [
            'groupe' => ['id' => $groupe->id, 'numero' => $numero],
            'classe' => $groupe->classe->only('id', 'numero', 'nom'),
            'cours' => $groupe->classe->cours->only('id', 'nom_cours', 'code', 'groupe'),
            'temoin' => $groupe->temoin?->only('id', 'prenom', 'nom'),
            'messages_count' => $groupe->echanges_count,
            'dernier_message' => $this->dernierMessage($groupe->echanges->first()),
        ];
    }

    /**
     * Résume le dernier message d'une conversation, ou null s'il n'y en a pas.
     *
     * @return array<string, mixed>|null
     */
    private function dernierMessage(?GroupeEchange $message): ?array
    {
        return $message ? [
            'extrait' => str($message->contenu)->stripTags()->squish()->limit(90)->value(),
            'auteur' => $message->auteur?->only('prenom', 'nom'),
            'envoye_le' => $message->created_at->toIso8601String(),
        ] : null;
    }
}
