<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Insemination extends Model
{
    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'article_id',
        'date',
        'type',
        'technicien',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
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

    /** La semence utilisee. */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function diagnosticGestation(): HasOne
    {
        return $this->hasOne(DiagnosticGestation::class);
    }
}
