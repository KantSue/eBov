<?php

namespace App\Events;

use App\Models\Prediction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Le modele de prevision signale qu'une vache produit nettement moins que
 * ce que son historique laissait attendre.
 *
 * Une chute brutale precede souvent une mammite : avertir le jour meme
 * change le pronostic, l'apprendre une semaine plus tard ne sert a rien.
 */
class AnomalieProductionDetectee
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Prediction $prediction) {}
}
