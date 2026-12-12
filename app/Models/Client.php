<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'exploitation_id',
        'nom',
        'type',
        'telephone',
        'adresse',
    ];

    /** Colonnes chiffrees en AES-256-GCM avec la cle de l'exploitation. */
    public const CHIFFREES = ['telephone'];

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function livraisons(): HasMany
    {
        return $this->hasMany(Livraison::class);
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }
}
