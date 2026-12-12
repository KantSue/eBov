<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    protected $fillable = [
        'exploitation_id',
        'nom',
        'categorie',
        'unite',
        'seuil_alerte',
        'delai_attente_lait_jours',
    ];

    protected function casts(): array
    {
        return [
            'seuil_alerte' => 'decimal:2',
            'delai_attente_lait_jours' => 'integer',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function mouvementsStock(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class);
    }

    public function inseminations(): HasMany
    {
        return $this->hasMany(Insemination::class);
    }

    public function lignesRation(): HasMany
    {
        return $this->hasMany(LigneRation::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }
}
