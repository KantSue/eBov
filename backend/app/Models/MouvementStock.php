<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementStock extends Model
{
    use BelongsToExploitation, HasFactory;

    protected $table = 'mouvements_stock';

    protected $fillable = [
        'exploitation_id',
        'intrant_id',
        'campagne_id',
        'activite_id',
        'user_id',
        'type',
        'quantite',
        'quantite_apres',
        'cout_unitaire',
        'date',
        'date_peremption',
        'motif',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:2',
            'quantite_apres' => 'decimal:2',
            'cout_unitaire' => 'decimal:2',
            'date' => 'date',
            'date_peremption' => 'date',
        ];
    }

    public function effetSurLeStock(): float
    {
        return in_array($this->type, Intrant::MOUVEMENTS_SORTANTS, true)
            ? -(float) $this->quantite
            : (float) $this->quantite;
    }

    public function intrant(): BelongsTo
    {
        return $this->belongsTo(Intrant::class);
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
