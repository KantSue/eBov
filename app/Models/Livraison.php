<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Livraison extends Model
{
    protected $fillable = [
        'exploitation_id',
        'ferme_id',
        'client_id',
        'facture_id',
        'date',
        'litres',
        'prix_litre',
        'qr_code',
        'signature',
    ];

    /** Enregistrement signe en RSA-PSS. */
    public const SIGNE = true;

    /** Enregistrement protege par une chaine d'integrite HMAC. */
    public const CHAINE_INTEGRITE = true;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'litres' => 'decimal:2',
            'prix_litre' => 'decimal:2',
        ];
    }

    /** Montant de la livraison, en ariary. */
    public function montant(): string
    {
        return bcmul((string) $this->litres, (string) $this->prix_litre, 2);
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function ferme(): BelongsTo
    {
        return $this->belongsTo(Ferme::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public function analyseQualite(): HasOne
    {
        return $this->hasOne(AnalyseQualite::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
