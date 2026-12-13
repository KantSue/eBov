<?php

namespace App\Listeners;

use App\Events\ProductionEnregistree;
use App\Events\RecetteEmise;
use App\Events\StockCritique;
use App\Services\ServiceTableauBord;

/**
 * Purge le cache du tableau de bord quand ses chiffres deviennent faux.
 *
 * Ce listener n'est pas mis en file, et c'est delibere : une invalidation
 * differee laisserait l'eleveur voir l'ancien total juste apres avoir saisi
 * une traite, ce qui lui ferait douter de l'application. L'operation est
 * une simple suppression de cle, elle coute quelques microsecondes.
 */
class InvaliderCacheTableauBord
{
    public function surProduction(ProductionEnregistree $evenement): void
    {
        ServiceTableauBord::oublier($evenement->production->exploitation_id);
    }

    public function surRecette(RecetteEmise $evenement): void
    {
        ServiceTableauBord::oublier($evenement->recette->exploitation_id);
    }

    public function surStock(StockCritique $evenement): void
    {
        ServiceTableauBord::oublier($evenement->intrant->exploitation_id);
    }
}
