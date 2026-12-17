<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activite extends Model
{
    use BelongsToExploitation, HasFactory;

    public const TYPES = [
        'alimentation',
        'vaccination',
        'chaleur',
        'insemination',
        'diagnostic_gestation',
        'velage',
        'tarissement',
        'pesee',
        'nettoyage',
        'entretien',
        'autre',
    ];

    public const TYPES_INDIVIDUELS = [
        'vaccination',
        'chaleur',
        'insemination',
        'diagnostic_gestation',
        'velage',
        'tarissement',
        'pesee',
    ];

    protected $fillable = [
        'exploitation_id',
        'campagne_id',
        'bovin_id',
        'intrant_id',
        'user_id',
        'type',
        'date',
        'description',
        'valeur_numerique',
        'quantite',
        'cout',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'valeur_numerique' => 'decimal:2',
            'quantite' => 'decimal:2',
            'cout' => 'decimal:2',
        ];
    }

    public function estAlimentation(): bool
    {
        return $this->type === 'alimentation';
    }

    public function scopeFiltre(Builder $query, array $filtres): void
    {
        $query
            ->when($filtres['recherche'] ?? null, fn (Builder $q, string $terme) => $q->where(
                fn (Builder $sous) => $sous
                    ->where('description', 'like', "%{$terme}%")
                    ->orWhereHas('bovin', fn (Builder $b) => $b
                        ->where('numero_boucle', 'like', "%{$terme}%")
                        ->orWhere('nom', 'like', "%{$terme}%"))
            ))
            ->when($filtres['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filtres['campagne_id'] ?? null, fn (Builder $q, int $id) => $q->where('campagne_id', $id))
            ->when($filtres['bovin_id'] ?? null, fn (Builder $q, int $id) => $q->where('bovin_id', $id))
            ->when($filtres['user_id'] ?? null, fn (Builder $q, int $id) => $q->where('user_id', $id))
            ->when($filtres['unite_production_id'] ?? null, fn (Builder $q, int $id) => $q
                ->whereHas('campagne', fn (Builder $c) => $c->where('unite_production_id', $id)))
            ->when($filtres['date_debut'] ?? null, fn (Builder $q, string $date) => $q->whereDate('date', '>=', $date))
            ->when($filtres['date_fin'] ?? null, fn (Builder $q, string $date) => $q->whereDate('date', '<=', $date));
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function intrant(): BelongsTo
    {
        return $this->belongsTo(Intrant::class);
    }

    public function partsAlimentation(): HasMany
    {
        return $this->hasMany(PartAlimentation::class);
    }

    public function mouvementsStock(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function depenses(): HasMany
    {
        return $this->hasMany(Depense::class);
    }
}
