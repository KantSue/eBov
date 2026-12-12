<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosticGestation extends Model
{
    protected $table = 'diagnostics_gestation';

    /** Duree moyenne de gestation d'une vache, en jours. */
    public const DUREE_GESTATION_JOURS = 283;

    protected $fillable = [
        'exploitation_id',
        'insemination_id',
        'date',
        'resultat',
        'date_velage_prevue',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'resultat' => 'boolean',
            'date_velage_prevue' => 'date',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function insemination(): BelongsTo
    {
        return $this->belongsTo(Insemination::class);
    }
}
