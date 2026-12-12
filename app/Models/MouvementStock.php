<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Database\Factories\MouvementStockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mouvement de stock : c'est la source de verite auditable du stock.
 *
 * La quantite est toujours positive ; c'est le type qui donne le sens.
 * quantite_apres fige le solde au moment du mouvement, ce qui rend chaque
 * ligne lisible isolement lors d'un controle.
 *
 * @property int $id
 * @property int $intrant_id
 * @property string $type
 * @property string $quantite
 * @property string $quantite_apres
 */
class MouvementStock extends Model
{
    /** @use HasFactory<MouvementStockFactory> */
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

    /**
     * Effet signe du mouvement sur le stock : positif pour une entree,
     * negatif pour une sortie.
     */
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
