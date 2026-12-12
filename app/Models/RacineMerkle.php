<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RacineMerkle extends Model
{
    protected $table = 'racines_merkle';

    protected $fillable = [
        'exploitation_id',
        'date',
        'racine',
        'nombre_feuilles',
        'signature',
    ];

    /** Enregistrement signe en RSA-PSS. */
    public const SIGNE = true;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'nombre_feuilles' => 'integer',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function traites(): HasMany
    {
        return $this->hasMany(Traite::class, 'racine_merkle_id');
    }
}
