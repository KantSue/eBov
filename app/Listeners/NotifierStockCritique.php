<?php

namespace App\Listeners;

use App\Events\StockCritique;
use App\Models\User;
use App\Notifications\AlerteStockCritique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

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
