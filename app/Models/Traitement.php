<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use App\Models\Concerns\ChaineHmac;
use App\Models\Concerns\ChiffreAttributs;
use Database\Factories\TraitementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Module specialise : soin administre a un animal.
 *
 * Ce modele cumule les trois protections du projet :
 *  - le diagnostic du veterinaire est chiffre (confidentialite medicale) ;
 *  - la ligne est chainee en HMAC (impossible de retoucher un soin apres
 *    coup pour faire disparaitre un delai d'attente) ;
 *  - fin_delai_attente porte la contrainte metier qui ecarte le lait.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property int $bovin_id
 * @property \Illuminate\Support\Carbon $date
 * @property string|null $diagnostic
 * @property int $delai_attente_jours
 * @property \Illuminate\Support\Carbon|null $fin_delai_attente
 */
class Traitement extends Model
{
    /** @use HasFactory<TraitementFactory> */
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

    /**
     * Le diagnostic reste confidentiel : il ne quitte la base que vers un
     * veterinaire ou un gerant, via TraitementResource.
     *
     * @return list<string>
     */
    public static function colonnesChiffrees(): array
    {
        return ['diagnostic'];
    }

    /**
     * Ce qui est scelle. Le diagnostic n'y figure pas : il est deja chiffre,
     * et l'inclure obligerait a le dechiffrer a chaque verification de
     * chaine. On scelle en revanche la date de fin de delai d'attente, qui
     * est precisement ce qu'un fraudeur voudrait raccourcir.
     *
     * @return array<string, mixed>
     */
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
