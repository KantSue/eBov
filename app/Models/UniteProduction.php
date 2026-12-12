<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Database\Factories\UniteProductionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Unite de production : etable, paturage, nurserie ou salle de traite.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property string $code
 * @property string $nom
 * @property string $type
 * @property int|null $capacite
 * @property string $etat
 */
class UniteProduction extends Model
{
    /** @use HasFactory<UniteProductionFactory> */
    use BelongsToExploitation, HasFactory;

    protected $table = 'unites_production';

    protected $fillable = [
        'exploitation_id',
        'code',
        'nom',
        'type',
        'capacite',
        'superficie_ha',
        'localisation',
        'etat',
        'date_creation',
    ];

    protected function casts(): array
    {
        return [
            'capacite' => 'integer',
            'superficie_ha' => 'decimal:2',
            'date_creation' => 'date',
        ];
    }

    public function campagnes(): HasMany
    {
        return $this->hasMany(Campagne::class);
    }

    public function bovins(): HasMany
    {
        return $this->hasMany(Bovin::class);
    }

    /**
     * Nombre de tetes restant a loger avant d'atteindre la capacite.
     * Negatif si l'unite est en surcharge.
     */
    public function placesRestantes(): ?int
    {
        if ($this->capacite === null) {
            return null;
        }

        return $this->capacite - $this->bovins()->whereNotIn('statut', ['vendue', 'morte', 'reformee'])->count();
    }
}
