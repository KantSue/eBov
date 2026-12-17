<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Bovin extends Model
{
    use BelongsToExploitation, HasFactory;

    public const STATUTS_PRODUCTIFS = ['en_lactation'];

    public const STATUTS_SORTIS = ['vendue', 'morte', 'reformee'];

    protected $fillable = [
        'exploitation_id',
        'unite_production_id',
        'mere_id',
        'numero_boucle',
        'nom',
        'race',
        'sexe',
        'date_naissance',
        'statut',
        'rang_lactation',
        'date_dernier_velage',
        'prix_acquisition',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'date_dernier_velage' => 'date',
            'rang_lactation' => 'integer',
            'prix_acquisition' => 'decimal:2',
        ];
    }

    public function scopePresents(Builder $query): void
    {
        $query->whereNotIn('statut', self::STATUTS_SORTIS);
    }

    public function scopeEnLactation(Builder $query): void
    {
        $query->whereIn('statut', self::STATUTS_PRODUCTIFS);
    }

    public function ageEnMois(?Carbon $reference = null): ?int
    {
        if ($this->date_naissance === null) {
            return null;
        }

        return (int) $this->date_naissance->diffInMonths($reference ?? now());
    }

    public function joursDeLactation(?Carbon $reference = null): ?int
    {
        if ($this->date_dernier_velage === null) {
            return null;
        }

        return (int) $this->date_dernier_velage->diffInDays($reference ?? now());
    }

    public function estSousDelaiAttente(?Carbon $date = null): bool
    {
        $date = $date ?? now();

        return $this->traitements()
            ->whereNotNull('fin_delai_attente')
            ->whereDate('fin_delai_attente', '>=', $date->toDateString())
            ->whereDate('date', '<=', $date->toDateString())
            ->exists();
    }

    public function uniteProduction(): BelongsTo
    {
        return $this->belongsTo(UniteProduction::class);
    }

    public function mere(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mere_id');
    }

    public function descendants(): HasMany
    {
        return $this->hasMany(self::class, 'mere_id');
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }

    public function activites(): HasMany
    {
        return $this->hasMany(Activite::class);
    }

    public function partsAlimentation(): HasMany
    {
        return $this->hasMany(PartAlimentation::class);
    }
}
