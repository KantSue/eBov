<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Database\Factories\CampagneFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cycle de production : la periode sur laquelle on compare les resultats.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property int $unite_production_id
 * @property string $nom
 * @property string $statut
 * @property \Illuminate\Support\Carbon $date_debut
 * @property \Illuminate\Support\Carbon $date_fin_prevue
 */
class Campagne extends Model
{
    /** @use HasFactory<CampagneFactory> */
    use BelongsToExploitation, HasFactory;

    protected $fillable = [
        'exploitation_id',
        'unite_production_id',
        'nom',
        'type_production',
        'date_debut',
        'date_fin_prevue',
        'date_fin_reelle',
        'statut',
        'objectif_litres',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin_prevue' => 'date',
            'date_fin_reelle' => 'date',
            'objectif_litres' => 'decimal:2',
        ];
    }

    /**
     * @param  Builder<Campagne>  $query
     */
    public function scopeActives(Builder $query): void
    {
        $query->where('statut', 'en_cours');
    }

    public function estOuverte(): bool
    {
        return in_array($this->statut, ['planifiee', 'en_cours'], true);
    }

    public function uniteProduction(): BelongsTo
    {
        return $this->belongsTo(UniteProduction::class);
    }

    public function activites(): HasMany
    {
        return $this->hasMany(Activite::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function recettes(): HasMany
    {
        return $this->hasMany(Recette::class);
    }

    public function depenses(): HasMany
    {
        return $this->hasMany(Depense::class);
    }
}
