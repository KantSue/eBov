<?php

namespace App\Listeners;

use App\Events\TraitementEnregistre;
use App\Models\User;
use App\Notifications\AlerteDelaiAttente;
use App\Services\ServiceTraitement;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class AvertirDuDelaiAttente implements ShouldQueue
{
    public function __construct(private readonly ServiceTraitement $traitements) {}

    public function handle(TraitementEnregistre $evenement): void
    {
        $traitement = $evenement->traitement;

        if ($traitement->fin_delai_attente === null) {
            return;
        }

        $destinataires = User::withoutGlobalScopes()
            ->where('exploitation_id', $traitement->exploitation_id)
            ->whereIn('role', ['gerant', 'responsable_elevage', 'trayeur', 'veterinaire'])
            ->where('actif', true)
            ->get();

        if ($destinataires->isEmpty()) {
            return;
        }

        Notification::send($destinataires, new AlerteDelaiAttente(
            $traitement,

            $this->traitements->productionsARisque($traitement)->count(),
        ));
    }
}
