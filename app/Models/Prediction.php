<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Database\Factories\PredictionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Sortie du service Python d'apprentissage automatique.
 *
 * Conserver valeur_predite et valeur_observee cote a cote permet de mesurer
 * la qualite du modele apres coup, et de justifier une mise a jour de
 * version autrement que par intuition.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property string $type
 * @property Carbon $date_prevue
 * @property string|null $valeur_predite
 * @property bool $anomalie
 * @property string|null $score
 */
class Prediction extends Model
{
    /** @use HasFactory<PredictionFactory> */
    use BelongsToExploitation, HasFactory;

    /** Les quatre usages du service d'apprentissage. */
    public const TYPES = ['production', 'anomalie', 'rupture_stock', 'rentabilite'];

    protected $fillable = [
        'exploitation_id',
        'type',
        'bovin_id',
        'intrant_id',
        'date_prevue',
        'valeur_predite',
        'valeur_observee',
        'anomalie',
        'score',
        'version_modele',
        'detail',
        'traitee',
    ];

    protected function casts(): array
    {
        return [
            'date_prevue' => 'date',
            'valeur_predite' => 'decimal:2',
            'valeur_observee' => 'decimal:2',
            'anomalie' => 'boolean',
            'score' => 'decimal:4',
            'detail' => 'array',
            'traitee' => 'boolean',
        ];
    }

    /**
     * Anomalies pas encore signalees a l'eleveur.
     *
     * @param  Builder<Prediction>  $query
     */
    public function scopeAlertesEnAttente(Builder $query): void
    {
        $query->where('anomalie', true)->where('traitee', false);
    }

    /**
     * Ecart relatif entre ce qui etait prevu et ce qui a ete observe.
     * Negatif quand l'animal a produit moins que prevu.
     */
    public function ecartRelatif(): ?float
    {
        if ($this->valeur_predite === null || $this->valeur_observee === null) {
            return null;
        }

        $prevu = (float) $this->valeur_predite;

        if ($prevu <= 0.0) {
            return null;
        }

        return ((float) $this->valeur_observee - $prevu) / $prevu;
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
