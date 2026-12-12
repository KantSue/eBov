<?php

namespace App\Events;

use App\Models\Production;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Une traite vient d'etre saisie.
 *
 * Plusieurs choses en decoulent sans que le controleur ait a les connaitre :
 * le cache du tableau de bord devient faux, et le service de prevision peut
 * comparer le volume obtenu a ce qu'il avait annonce.
 */
class ProductionEnregistree
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Production $production) {}
}
