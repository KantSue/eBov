<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use App\Models\Concerns\ChiffreAttributs;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Acheteur du lait ou des animaux.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property string $nom
 * @property string $type
 * @property string|null $telephone
 */
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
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

    /**
     * Donnee de contact, protegee au meme titre que celle d'un salarie.
     *
     * @return list<string>
     */
    public static function colonnesChiffrees(): array
    {
        return ['telephone'];
    }

    public function recettes(): HasMany
    {
        return $this->hasMany(Recette::class);
    }
}
