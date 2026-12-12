<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;

class Depense extends Model
{
    use BelongsToExploitation;

    protected $fillable = [
        'exploitation_id',
        'date',
        'categorie',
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
}
