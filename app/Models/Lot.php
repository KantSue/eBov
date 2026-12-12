<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lot extends Model
{
    protected $fillable = [
        'exploitation_id',
        'ferme_id',
        'nom',
        'type',
    ];

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function ferme(): BelongsTo
    {
        return $this->belongsTo(Ferme::class);
    }

    public function bovins(): HasMany
    {
        return $this->hasMany(Bovin::class);
    }

    public function rations(): HasMany
    {
        return $this->hasMany(Ration::class);
    }
}
