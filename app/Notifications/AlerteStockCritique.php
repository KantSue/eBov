<?php

namespace App\Notifications;

use App\Models\Intrant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Previent qu'un intrant est tombe au niveau d'alerte.
 *
 * Canal « database » et non « mail », pour trois raisons :
 *  - l'application est consommee par Angular, qui lit les notifications via
 *    l'API et les affiche dans l'interface ou l'eleveur travaille deja ;
 *  - une exploitation rurale n'a pas toujours de messagerie relevee ;
 *  - aucune dependance a un serveur SMTP pour une fonction essentielle.
 *
 * Le canal mail reste ajoutable en une ligne si le besoin apparait.
 */
class AlerteStockCritique extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Intrant $intrant,
        private readonly float $quantiteRestante,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'stock_critique',
            'titre' => 'Stock critique : '.$this->intrant->nom,
            'message' => sprintf(
                'Il reste %.2f %s de « %s », pour un seuil d\'alerte de %.2f.',
                $this->quantiteRestante,
                $this->intrant->unite,
                $this->intrant->nom,
                (float) $this->intrant->seuil_alerte,
            ),
            'intrant_id' => $this->intrant->id,
            'quantite_restante' => $this->quantiteRestante,
            'seuil_alerte' => (float) $this->intrant->seuil_alerte,
            'gravite' => $this->quantiteRestante <= 0 ? 'rupture' : 'alerte',
        ];
    }
}
