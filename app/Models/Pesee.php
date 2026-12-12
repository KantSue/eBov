<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pesee extends Model
{
    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'date',
        'poids_kg',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'poids_kg' => 'decimal:2',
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
}
