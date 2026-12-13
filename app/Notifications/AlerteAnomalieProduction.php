<?php

namespace App\Notifications;

use App\Models\Prediction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Signale qu'une vache produit nettement moins que ce que son historique
 * laissait attendre.
 *
 * L'interet n'est pas le chiffre mais le delai : une chute de production
 * precede souvent de deux a trois jours les signes cliniques d'une mammite.
 * Prevenir le jour meme laisse le temps d'examiner l'animal ; le decouvrir
 * en fin de mois sur un graphique ne sert plus a rien.
 */
class AlerteAnomalieProduction extends Notification
{
    use Queueable;

    public function __construct(private readonly Prediction $prediction) {}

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
        $bovin = $this->prediction->bovin;
        $ecart = $this->prediction->ecartRelatif();

        return [
            'type' => 'anomalie_production',
            'titre' => 'Baisse anormale : bovin '.$bovin?->numero_boucle,
            'message' => $ecart === null
                ? sprintf('Production inhabituelle detectee sur le bovin %s.', $bovin?->numero_boucle)
                : sprintf(
                    'Le bovin %s a produit %.1f %% de moins que prevu le %s (%.2f L au lieu de %.2f L).',
                    $bovin?->numero_boucle,
                    abs($ecart) * 100,
                    $this->prediction->date_prevue->format('d/m/Y'),
                    (float) $this->prediction->valeur_observee,
                    (float) $this->prediction->valeur_predite,
                ),
            'prediction_id' => $this->prediction->id,
            'bovin_id' => $this->prediction->bovin_id,
            'litres_prevus' => (float) $this->prediction->valeur_predite,
            'litres_observes' => (float) $this->prediction->valeur_observee,
            'ecart_relatif' => $ecart,
            'version_modele' => $this->prediction->version_modele,
            'gravite' => $ecart !== null && $ecart <= -0.4 ? 'urgent' : 'alerte',
        ];
    }
}
