<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produit extends Model
{
    protected $fillable = [#permet à laravel d'autoriser le remplissage du collone
        'nom',
        'quantite',
        'prix',
        'fournisseur_id'
    ];
    public function fournisseurs():BelongsTo
    {
        return $this->belongsTo(Fournisseurs::class, 'fournisseur_id');
    }
}
