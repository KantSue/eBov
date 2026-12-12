<?php

namespace App\Events;

use App\Models\Traitement;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Un soin vient d'etre administre a un animal.
 *
 * L'evenement declenche l'avertissement sur le delai d'attente du lait :
 * c'est la contrainte metier du module sanitaire, et l'eleveur doit
 * l'apprendre immediatement, pas en relisant la fiche.
 */
class TraitementEnregistre
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Traitement $traitement) {}
}
