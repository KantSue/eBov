<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lot extends Model
{
    use BelongsToExploitation;

    protected $fillable = [
        'exploitation_id',
        'ferme_id',
        'nom',
        'type',
    ];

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
