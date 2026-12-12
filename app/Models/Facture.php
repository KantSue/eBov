<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facture extends Model
{
    protected $fillable = [
        'exploitation_id',
        'client_id',
        'numero',
        'date',
        'montant_total',
        'statut',
        'signature',
        'chemin_pdf',
    ];

    /** Enregistrement signe en RSA-PSS des son emission. */
    public const SIGNE = true;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'montant_total' => 'decimal:2',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function livraisons(): HasMany
    {
        return $this->hasMany(Livraison::class);
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }
}
