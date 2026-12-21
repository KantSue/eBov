<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Intrant extends Model
{
    use BelongsToExploitation, HasFactory;

    public const MOUVEMENTS_SORTANTS = ['sortie', 'consommation'];

    protected $fillable = [
        'exploitation_id',
        'nom',
        'categorie',
        'unite',
        'quantite_disponible',
        'seuil_alerte',
        'cout_unitaire_moyen',
        'delai_attente_lait_jours',
    ];

    protected function casts(): array
    {
        return [
            'quantite_disponible' => 'decimal:2',
            'seuil_alerte' => 'decimal:2',
            'cout_unitaire_moyen' => 'decimal:2',
            'delai_attente_lait_jours' => 'integer',
        ];
    }

    public function scopeEnAlerte(Builder $query): void
    {
        $query->whereColumn('quantite_disponible', '<=', 'seuil_alerte')
            ->where('seuil_alerte', '>', 0);
    }

    public function estEnAlerte(): bool
    {
        return (float) $this->seuil_alerte > 0
            && (float) $this->quantite_disponible <= (float) $this->seuil_alerte;
    }

    public function imposeUnDelaiAttente(): bool
    {
        return $this->delai_attente_lait_jours !== null && $this->delai_attente_lait_jours > 0;
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }
}
