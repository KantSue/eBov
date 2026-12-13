<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Database\Factories\BovinFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Fiche individuelle d'un animal.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property string $numero_boucle
 * @property string $race
 * @property string $sexe
 * @property string $statut
 * @property Carbon $date_naissance
 * @property Carbon|null $date_dernier_velage
 * @property int $rang_lactation
 */
class Bovin extends Model
{
    /** @use HasFactory<BovinFactory> */
    use BelongsToExploitation, HasFactory;

    /** Statuts pour lesquels une traite a un sens. */
    public const STATUTS_PRODUCTIFS = ['en_lactation'];

    /** Statuts qui retirent l'animal de l'effectif present. */
    public const STATUTS_SORTIS = ['vendue', 'morte', 'reformee'];

    protected $fillable = [
        'exploitation_id',
        'unite_production_id',
        'mere_id',
        'numero_boucle',
        'nom',
        'race',
        'sexe',
        'date_naissance',
        'statut',
        'rang_lactation',
        'date_dernier_velage',
        'prix_acquisition',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'date_dernier_velage' => 'date',
            'rang_lactation' => 'integer',
            'prix_acquisition' => 'decimal:2',
        ];
    }

    /**
     * @param  Builder<Bovin>  $query
     */
    public function scopePresents(Builder $query): void
    {
        $query->whereNotIn('statut', self::STATUTS_SORTIS);
    }

    /**
     * @param  Builder<Bovin>  $query
     */
    public function scopeEnLactation(Builder $query): void
    {
        $query->whereIn('statut', self::STATUTS_PRODUCTIFS);
    }

    /**
     * Age en mois, ou null si la date de naissance n'est pas chargee.
     *
     * Le cas se produit vraiment : une liste d'activites ne charge que
     * l'identifiant, le numero de boucle et le nom de l'animal, pour ne pas
     * tirer deux cents fiches completes. L'age n'est alors pas calculable,
     * et renvoyer null vaut mieux que de faire tomber la reponse entiere.
     */
    public function ageEnMois(?Carbon $reference = null): ?int
    {
        if ($this->date_naissance === null) {
            return null;
        }

        return (int) $this->date_naissance->diffInMonths($reference ?? now());
    }

    /**
     * Jours ecoules depuis le dernier velage : variable d'entree principale
     * du modele de prevision, car la courbe de lactation en depend.
     */
    public function joursDeLactation(?Carbon $reference = null): ?int
    {
        if ($this->date_dernier_velage === null) {
            return null;
        }

        return (int) $this->date_dernier_velage->diffInDays($reference ?? now());
    }

    /**
     * Vrai si l'animal est sous delai d'attente a la date donnee : son lait
     * doit alors etre ecarte de la collecte.
     */
    public function estSousDelaiAttente(?Carbon $date = null): bool
    {
        $date = $date ?? now();

        return $this->traitements()
            ->whereNotNull('fin_delai_attente')
            ->whereDate('fin_delai_attente', '>=', $date->toDateString())
            ->whereDate('date', '<=', $date->toDateString())
            ->exists();
    }

    public function uniteProduction(): BelongsTo
    {
        return $this->belongsTo(UniteProduction::class);
    }

    public function mere(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mere_id');
    }

    public function descendants(): HasMany
    {
        return $this->hasMany(self::class, 'mere_id');
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }

    public function activites(): HasMany
    {
        return $this->hasMany(Activite::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }
}
