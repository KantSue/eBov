<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use App\Models\Concerns\ChaineHmac;
use Database\Factories\ProductionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Une traite : la donnee la plus sensible du projet.
 *
 * C'est sur elle que reposent la paie du trayeur, la facturation de la
 * laiterie et les previsions. Elle est donc chainee en HMAC ligne a ligne,
 * puis scellee chaque nuit par une racine de Merkle signee.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property int $bovin_id
 * @property Carbon $date
 * @property string $moment
 * @property string $litres
 * @property bool $lait_ecarte
 */
class Production extends Model
{
    /** @use HasFactory<ProductionFactory> */
    use BelongsToExploitation, ChaineHmac, HasFactory;

    protected $fillable = [
        'exploitation_id',
        'campagne_id',
        'bovin_id',
        'user_id',
        'date',
        'moment',
        'litres',
        'lait_ecarte',
        'motif_ecart',
        'taux_matiere_grasse',
        'taux_proteine',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'litres' => 'decimal:2',
            'lait_ecarte' => 'boolean',
            'annulee_le' => 'datetime',
            'taux_matiere_grasse' => 'decimal:2',
            'taux_proteine' => 'decimal:2',
        ];
    }

    /**
     * Lait reellement collectable.
     *
     * Deux exclusions, pour deux raisons differentes : le lait ecarte reste
     * trace pour l'historique de l'animal mais n'est pas livrable, et une
     * traite annulee est une erreur de saisie qui n'a jamais eu lieu. Dans
     * les deux cas la ligne demeure, puisqu'elle est scellee.
     *
     * @param  Builder<Production>  $query
     */
    public function scopeCollectable(Builder $query): void
    {
        $query->where('lait_ecarte', false)->whereNull('annulee_le');
    }

    /**
     * Traites qui comptent encore, lait ecarte compris.
     *
     * @param  Builder<Production>  $query
     */
    public function scopeNonAnnulees(Builder $query): void
    {
        $query->whereNull('annulee_le');
    }

    public function estAnnulee(): bool
    {
        return $this->annulee_le !== null;
    }

    /**
     * @param  Builder<Production>  $query
     */
    public function scopeDuJour(Builder $query, string $date): void
    {
        $query->whereDate('date', $date);
    }

    /**
     * Ce qui est scelle : tout ce qui determine le volume et son origine.
     * Changer les litres, la date, l'animal ou le fait d'ecarter le lait
     * invalide l'empreinte, donc toute la suite de la chaine.
     *
     * @return array<string, mixed>
     */
    public function donneesAChainer(): array
    {
        return [
            'bovin_id' => (int) $this->bovin_id,
            'campagne_id' => (int) $this->campagne_id,
            'user_id' => $this->user_id === null ? null : (int) $this->user_id,
            'date' => $this->asDateTime($this->date)->toDateString(),
            'moment' => (string) $this->moment,
            'litres' => number_format((float) $this->litres, 2, '.', ''),
            'lait_ecarte' => (bool) $this->lait_ecarte,
        ];
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }

    public function trayeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function racineMerkle(): BelongsTo
    {
        return $this->belongsTo(RacineMerkle::class);
    }
}
