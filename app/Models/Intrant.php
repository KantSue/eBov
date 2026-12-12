<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Database\Factories\IntrantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Intrant consomme par l'exploitation.
 *
 * quantite_disponible n'est jamais modifiee directement par un controleur :
 * seul StockService y touche, dans une transaction et apres avoir verrouille
 * la ligne. C'est ce qui garantit qu'un stock ne devient jamais negatif,
 * meme si deux utilisateurs servent le dernier sac au meme instant.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property string $nom
 * @property string $categorie
 * @property string $unite
 * @property string $quantite_disponible
 * @property string $seuil_alerte
 * @property int|null $delai_attente_lait_jours
 */
class Intrant extends Model
{
    /** @use HasFactory<IntrantFactory> */
    use BelongsToExploitation, HasFactory;

    /** Types de mouvement qui diminuent le stock. */
    public const MOUVEMENTS_SORTANTS = ['sortie', 'consommation'];

    protected $fillable = [
        'exploitation_id',
        'nom',
        'categorie',
        'unite',
        'quantite_disponible',
        'seuil_alerte',
        'cout_unitaire_moyen',
        'delai_attente_lait_jours',
    ];

    protected function casts(): array
    {
        return [
            'quantite_disponible' => 'decimal:2',
            'seuil_alerte' => 'decimal:2',
            'cout_unitaire_moyen' => 'decimal:2',
            'delai_attente_lait_jours' => 'integer',
        ];
    }

    /**
     * Intrants dont le stock est tombe au niveau d'alerte.
     *
     * @param  Builder<Intrant>  $query
     */
    public function scopeEnAlerte(Builder $query): void
    {
        $query->whereColumn('quantite_disponible', '<=', 'seuil_alerte')
            ->where('seuil_alerte', '>', 0);
    }

    public function estEnAlerte(): bool
    {
        return (float) $this->seuil_alerte > 0
            && (float) $this->quantite_disponible <= (float) $this->seuil_alerte;
    }

    /**
     * Vrai si administrer cet intrant rend le lait impropre a la collecte.
     */
    public function imposeUnDelaiAttente(): bool
    {
        return $this->delai_attente_lait_jours !== null && $this->delai_attente_lait_jours > 0;
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }
}
