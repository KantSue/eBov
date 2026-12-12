<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Bovin extends Model
{
    protected $fillable = [
        'exploitation_id',
        'ferme_id',
        'lot_id',
        'mere_id',
        'velage_naissance_id',
        'numero_boucle',
        'nom',
        'race',
        'sexe',
        'date_naissance',
        'statut',
        'rang_lactation',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'rang_lactation' => 'integer',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function ferme(): BelongsTo
    {
        return $this->belongsTo(Ferme::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    /** La mere de l'animal (auto-reference). */
    public function mere(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mere_id');
    }

    /** Les descendants directs de l'animal. */
    public function descendants(): HasMany
    {
        return $this->hasMany(self::class, 'mere_id');
    }

    /** Le velage dont l'animal est issu. */
    public function velageNaissance(): BelongsTo
    {
        return $this->belongsTo(Velage::class, 'velage_naissance_id');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementBovin::class);
    }

    public function pesees(): HasMany
    {
        return $this->hasMany(Pesee::class);
    }

    public function chaleurs(): HasMany
    {
        return $this->hasMany(Chaleur::class);
    }

    public function inseminations(): HasMany
    {
        return $this->hasMany(Insemination::class);
    }

    public function velages(): HasMany
    {
        return $this->hasMany(Velage::class);
    }

    public function tarissements(): HasMany
    {
        return $this->hasMany(Tarissement::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class);
    }

    public function traites(): HasMany
    {
        return $this->hasMany(Traite::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
