<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vaccination extends Model
{
    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'article_id',
        'date',
        'rappel_prevu',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'rappel_prevu' => 'date',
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

    /** Le vaccin administre. */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
