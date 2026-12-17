<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UniteProduction extends Model
{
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

    public function placesRestantes(): ?int
    {
        if ($this->capacite === null) {
            return null;
        }

        return $this->capacite - $this->bovins()->whereNotIn('statut', ['vendue', 'morte', 'reformee'])->count();
    }
}
