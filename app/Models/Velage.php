<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Velage extends Model
{
    use BelongsToExploitation;

    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'date',
        'difficulte',
        'nombre_veaux',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'nombre_veaux' => 'integer',
        ];
    }

    /** La mere qui a vele. */
    public function mere(): BelongsTo
    {
        return $this->belongsTo(Bovin::class, 'bovin_id');
    }

    /** Les veaux issus de ce velage. */
    public function veaux(): HasMany
    {
        return $this->hasMany(Bovin::class, 'velage_naissance_id');
    }
}
