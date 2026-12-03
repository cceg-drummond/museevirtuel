<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcheancierEtape extends Model
{
    protected $fillable = [
        'cours_id',
        'semaine',
        'periode',
        'etape',
        'is_done',
        'ordre',
    ];

    /**
     * Retourne les casts de colonnes pour l'hydratation automatique.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
            'semaine' => 'integer',
            'periode' => 'integer',
            'ordre' => 'integer',
        ];
    }

    /**
     * Retourne le cours auquel appartient cette étape.
     */
    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class);
    }

    /**
     * Retourne les progressions individuelles des étudiants pour cette étape.
     */
    public function etudiantProgress(): HasMany
    {
        return $this->hasMany(EcheancierEtudiantProgress::class, 'echeancier_etape_id');
    }

    /**
     * Garde les étapes que l'étudiant n'a pas cochées.
     */
    public function scopeNonCocheesPar(Builder $query, User $user): void
    {
        $query->whereDoesntHave(
            'etudiantProgress',
            fn (Builder $q) => $q->where('user_id', $user->id)->where('is_done', true)
        );
    }

    /**
     * Garde les étapes que l'étudiant a cochées.
     */
    public function scopeCocheesPar(Builder $query, User $user): void
    {
        $query->whereHas('etudiantProgress', fn (Builder $q) => $q->where('user_id', $user->id)->where('is_done', true));
    }
}
