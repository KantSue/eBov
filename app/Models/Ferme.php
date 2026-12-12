<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ferme extends Model
{
    protected $fillable = [
        'exploitation_id',
        'nom',
        'localisation',
        'superficie_ha',
    ];

    protected function casts(): array
    {
        return [
            'superficie_ha' => 'decimal:2',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }

    public function bovins(): HasMany
    {
        return $this->hasMany(Bovin::class);
    }

    public function livraisons(): HasMany
    {
        return $this->hasMany(Livraison::class);
    }
}
