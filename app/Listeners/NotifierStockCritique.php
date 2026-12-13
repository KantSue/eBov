<?php

namespace App\Listeners;

use App\Events\StockCritique;
use App\Models\User;
use App\Notifications\AlerteStockCritique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * Previent les responsables quand un stock passe au rouge.
 *
 * Le listener est mis en file : notifier plusieurs utilisateurs ne doit pas
 * ralentir la saisie du trayeur qui a declenche l'alerte. Si la file n'est
 * pas traitee, la saisie a tout de meme abouti, ce qui est le bon ordre de
 * priorite.
 *
 * Seuls gerant et responsable d'elevage sont avertis : un trayeur ne passe
 * pas commande, l'alerter chaque jour l'habituerait a ignorer ses
 * notifications.
 */
class NotifierStockCritique implements ShouldQueue
{
    public function handle(StockCritique $evenement): void
    {
        $destinataires = User::withoutGlobalScopes()
            ->where('exploitation_id', $evenement->intrant->exploitation_id)
            ->whereIn('role', ['gerant', 'responsable_elevage'])
            ->where('actif', true)
            ->get();

        if ($destinataires->isEmpty()) {
            return;
        }

        Notification::send(
            $destinataires,
            new AlerteStockCritique($evenement->intrant, $evenement->quantiteRestante),
        );
    }
}
