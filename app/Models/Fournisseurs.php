<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fournisseurs extends Model
{
    protected $fillable=[
        'nom',
        'telephone',
        'adresse',
        'email'
    ];
    public function produits():HasMany
    {
        return $this->hasMany(Produit::class, 'fournisseur_id');
    }
}
