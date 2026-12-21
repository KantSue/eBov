<?php

namespace App\Notifications;

use App\Models\Intrant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AlerteStockCritique extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Intrant $intrant,
        private readonly float $quantiteRestante,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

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
