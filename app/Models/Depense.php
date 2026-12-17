<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Depense extends Model
{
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
