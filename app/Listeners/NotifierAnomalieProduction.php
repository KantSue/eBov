<?php

namespace App\Listeners;

use App\Events\AnomalieProductionDetectee;
use App\Models\User;
use App\Notifications\AlerteAnomalieProduction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * Transmet une anomalie de production aux personnes capables d'agir.
 *
 * La prediction est marquee comme traitee : sans cela, chaque execution du
 * job de detection renverrait la meme alerte, et l'eleveur finirait par ne
 * plus les lire.
 */
class NotifierAnomalieProduction implements ShouldQueue
{
    public function handle(AnomalieProductionDetectee $evenement): void
    {
        $prediction = $evenement->prediction;

        $destinataires = User::withoutGlobalScopes()
            ->where('exploitation_id', $prediction->exploitation_id)
            ->whereIn('role', ['gerant', 'responsable_elevage', 'veterinaire'])
            ->where('actif', true)
            ->get();

        if ($destinataires->isNotEmpty()) {
            Notification::send($destinataires, new AlerteAnomalieProduction($prediction));
        }

        $prediction->forceFill(['traitee' => true])->save();
    }
}
