<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementBovin extends Model
{
    use BelongsToExploitation;

    protected $table = 'mouvements_bovins';

    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'type',
        'date',
        'motif',
        'montant',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'montant' => 'decimal:2',
        ];
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }
}
