<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chaleur extends Model
{
    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'user_id',
        'date_observation',
        'intensite',
    ];

    protected function casts(): array
    {
        return [
            'date_observation' => 'date',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
