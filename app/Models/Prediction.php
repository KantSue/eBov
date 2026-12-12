<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediction extends Model
{
    protected $fillable = [
        'exploitation_id',
        'type',
        'bovin_id',
        'article_id',
        'date_prevue',
        'valeur_predite',
        'anomalie',
        'score',
        'version_modele',
    ];

    protected function casts(): array
    {
        return [
            'date_prevue' => 'date',
            'valeur_predite' => 'decimal:2',
            'anomalie' => 'boolean',
            'score' => 'decimal:4',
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

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
