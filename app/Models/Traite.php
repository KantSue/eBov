<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Traite extends Model
{
    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'user_id',
        'racine_merkle_id',
        'date',
        'moment',
        'litres',
        'lait_ecarte',
    ];

    /** Enregistrement protege par une chaine d'integrite HMAC. */
    public const CHAINE_INTEGRITE = true;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'litres' => 'decimal:2',
            'lait_ecarte' => 'boolean',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }

    /** Le trayeur. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function racineMerkle(): BelongsTo
    {
        return $this->belongsTo(RacineMerkle::class, 'racine_merkle_id');
    }
}
