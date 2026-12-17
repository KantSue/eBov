<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use App\Models\Concerns\ChaineHmac;
use App\Models\Concerns\ChiffreAttributs;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Traitement extends Model
{
    use BelongsToExploitation, ChaineHmac, ChiffreAttributs, HasFactory;

    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'campagne_id',
        'intrant_id',
        'user_id',
        'date',
        'motif',
        'diagnostic',
        'dose',
        'cout',
        'delai_attente_jours',
        'fin_delai_attente',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'fin_delai_attente' => 'date',
            'delai_attente_jours' => 'integer',
            'cout' => 'decimal:2',
        ];
    }

    public static function colonnesChiffrees(): array
    {
        return ['diagnostic'];
    }

    public function donneesAChainer(): array
    {
        return [
            'bovin_id' => (int) $this->bovin_id,
            'intrant_id' => $this->intrant_id === null ? null : (int) $this->intrant_id,
            'date' => $this->asDateTime($this->date)->toDateString(),
            'motif' => (string) $this->motif,
            'dose' => (string) $this->dose,
            'delai_attente_jours' => (int) $this->delai_attente_jours,
            'fin_delai_attente' => $this->fin_delai_attente === null
                ? null
                : $this->asDateTime($this->fin_delai_attente)->toDateString(),
        ];
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function intrant(): BelongsTo
    {
        return $this->belongsTo(Intrant::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function depenses(): HasMany
    {
        return $this->hasMany(Depense::class);
    }
}
