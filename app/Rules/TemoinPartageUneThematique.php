<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Vérifie que le témoin choisi partage au moins une thématique avec le groupe.
 */
class TemoinPartageUneThematique implements ValidationRule
{
    /**
     * @param  array<int, int|string>  $thematiques  Thématiques choisies pour le groupe
     */
    public function __construct(private readonly array $thematiques) {}

    /**
     * Refuse un témoin qui ne partage aucune thématique avec celles du groupe.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $partage = User::whereKey($value)
            ->whereHas('thematiquesChoisies', fn ($query) => $query->whereIn('thematiques.id', $this->thematiques))
            ->exists();

        if (! $partage) {
            $fail(__('groupe.personne_agee_id.thematique'));
        }
    }
}
