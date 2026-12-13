<?php

namespace App\Notifications;

use App\Models\Traitement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Previent que le lait d'un animal doit etre ecarte de la collecte.
 *
 * C'est la notification qui porte la contrainte metier du projet. Livrer du
 * lait sous antibiotique contamine toute la citerne de la laiterie : la
 * perte se chiffre en centaines de litres, et l'exploitation peut etre
 * declassee. L'information doit donc arriver tout de suite, et nommer la
 * date precise ou le lait redevient collectable.
 */
class AlerteDelaiAttente extends Notification
{
    use Queueable;

    /**
     * @param  int  $productionsARisque  traites deja saisies qui tombent dans le delai
     */
    public function __construct(
        private readonly Traitement $traitement,
        private readonly int $productionsARisque = 0,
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
            // Si des traites ont deja ete saisies dans la periode, l'eleveur
            // doit le savoir : ce lait est peut-etre deja parti.
            'productions_a_risque' => $this->productionsARisque,
            'gravite' => $this->productionsARisque > 0 ? 'urgent' : 'information',
        ];
    }
}
