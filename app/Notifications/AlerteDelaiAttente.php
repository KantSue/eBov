<?php

namespace App\Notifications;

use App\Models\Traitement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AlerteDelaiAttente extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Traitement $traitement,
        private readonly int $productionsARisque = 0,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $bovin = $this->traitement->bovin;
        $fin = $this->traitement->fin_delai_attente;

        return [
            'type' => 'delai_attente',
            'titre' => 'Lait a ecarter : bovin '.$bovin?->numero_boucle,
            'message' => $fin === null
                ? sprintf('Traitement enregistre pour %s, sans delai d\'attente.', $bovin?->numero_boucle)
                : sprintf(
                    'Le lait du bovin %s doit etre ecarte jusqu\'au %s inclus (%d jours).',
                    $bovin?->numero_boucle,
                    $fin->format('d/m/Y'),
                    $this->traitement->delai_attente_jours,
                ),
            'traitement_id' => $this->traitement->id,
            'bovin_id' => $this->traitement->bovin_id,
            'fin_delai_attente' => $fin?->toDateString(),

            'productions_a_risque' => $this->productionsARisque,
            'gravite' => $this->productionsARisque > 0 ? 'urgent' : 'information',
        ];
    }
}
