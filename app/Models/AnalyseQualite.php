<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyseQualite extends Model
{
    use BelongsToExploitation;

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

    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class);
    }
}
