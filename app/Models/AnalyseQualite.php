<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyseQualite extends Model
{
    protected $table = 'analyses_qualite';

    protected $fillable = [
        'exploitation_id',
        'livraison_id',
        'taux_matiere_grasse',
        'taux_proteine',
        'cellules',
    ];

    protected function casts(): array
    {
        return [
            'taux_matiere_grasse' => 'decimal:2',
            'taux_proteine' => 'decimal:2',
            'cellules' => 'integer',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class);
    }
}
