<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
