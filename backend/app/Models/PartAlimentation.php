<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartAlimentation extends Model
{
    use BelongsToExploitation;

    protected $table = 'parts_alimentation';

    protected $fillable = [
        'exploitation_id',
        'activite_id',
        'bovin_id',
        'campagne_id',
        'intrant_id',
        'date',
        'quantite',
        'cout',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantite' => 'decimal:2',
            'cout' => 'decimal:2',
        ];
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }

    public function intrant(): BelongsTo
    {
        return $this->belongsTo(Intrant::class);
    }
}
