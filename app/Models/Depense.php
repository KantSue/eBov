<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Database\Factories\DepenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Charge de l'exploitation.
 *
 * Les liens vers une activite ou un traitement permettent de remonter de la
 * depense a l'operation qui l'a causee : c'est ce qui rend le cout d'une
 * campagne explicable ligne par ligne, et pas seulement totalisable.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property string $categorie
 * @property Carbon $date
 * @property string $montant
 */
class Depense extends Model
{
    /** @use HasFactory<DepenseFactory> */
    use BelongsToExploitation, HasFactory;

    public const CATEGORIES = [
        'alimentation',
        'veterinaire',
        'main_doeuvre',
        'energie',
        'materiel',
        'transport',
        'autre',
    ];

    protected $fillable = [
        'exploitation_id',
        'campagne_id',
        'activite_id',
        'traitement_id',
        'user_id',
        'categorie',
        'date',
        'montant',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'montant' => 'decimal:2',
        ];
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }

    public function traitement(): BelongsTo
    {
        return $this->belongsTo(Traitement::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
