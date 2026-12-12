<?php

namespace App\Events;

use App\Models\Intrant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Le stock d'un intrant vient de passer sous son seuil d'alerte.
 *
 * Emis par StockService apres la transaction, jamais pendant : si la
 * transaction etait annulee, l'alerte aurait ete envoyee pour un mouvement
 * qui n'a jamais eu lieu.
 */
class StockCritique
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Intrant $intrant,
        public readonly float $quantiteRestante,
    ) {}
}
