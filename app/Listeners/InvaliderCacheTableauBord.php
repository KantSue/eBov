<?php

namespace App\Listeners;

use App\Events\ProductionEnregistree;
use App\Events\RecetteEmise;
use App\Events\StockCritique;
use App\Services\ServiceTableauBord;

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
