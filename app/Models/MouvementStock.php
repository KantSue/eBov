<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementStock extends Model
{
    protected $table = 'mouvements_stock';

    protected $fillable = [
        'exploitation_id',
        'article_id',
        'type',
        'quantite',
        'cout_unitaire',
        'date',
        'date_peremption',
        'motif',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:2',
            'cout_unitaire' => 'decimal:2',
            'date' => 'date',
            'date_peremption' => 'date',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
