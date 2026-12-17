<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use App\Models\Concerns\ChiffreAttributs;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use BelongsToExploitation, ChiffreAttributs, HasFactory;

    protected $fillable = [
        'exploitation_id',
        'nom',
        'type',
        'telephone',
        'adresse',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    public static function colonnesChiffrees(): array
    {
        return ['telephone'];
    }

    public function recettes(): HasMany
    {
        return $this->hasMany(Recette::class);
    }
}
