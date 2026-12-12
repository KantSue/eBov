<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    protected $fillable = [
        'exploitation_id',
        'facture_id',
        'date',
        'montant',
        'mode',
        'reference_transaction',
    ];

    /** Colonnes chiffrees en AES-256-GCM avec la cle de l'exploitation. */
    public const CHIFFREES = ['reference_transaction'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'montant' => 'decimal:2',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }
}
