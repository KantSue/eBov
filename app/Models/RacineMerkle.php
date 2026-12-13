<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Scellement quotidien de la production.
 *
 * La chaine HMAC protege chaque ligne ; la racine de Merkle protege la
 * journee entiere en un seul condense, et sa signature RSA prouve que ce
 * condense vient bien de l'exploitation. Un controleur n'a donc besoin que
 * de cette ligne et de la cle publique pour verifier une journee complete.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property Carbon $date
 * @property string $racine
 * @property int $nombre_feuilles
 * @property string|null $signature
 */
class RacineMerkle extends Model
{
    use BelongsToExploitation;

    protected $table = 'racines_merkle';

    protected $fillable = [
        'exploitation_id',
        'date',
        'racine',
        'nombre_feuilles',
        'signature',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'nombre_feuilles' => 'integer',
        ];
    }

    /**
     * Document signe : la racine seule ne suffirait pas, il faut y joindre
     * la date et l'exploitation pour qu'une signature ne puisse pas etre
     * rejouee sur une autre journee.
     */
    public function documentASigner(): string
    {
        return json_encode([
            'date' => $this->asDateTime($this->date)->toDateString(),
            'exploitation_id' => (int) $this->exploitation_id,
            'nombre_feuilles' => (int) $this->nombre_feuilles,
            'racine' => (string) $this->racine,
        ], JSON_UNESCAPED_SLASHES);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }
}
