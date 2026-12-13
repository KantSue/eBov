<?php

namespace App\Jobs;

use App\Services\ServiceMerkle;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Scelle la production d'une journee pour une exploitation.
 *
 * Travail differe pour deux raisons : il porte sur toutes les traites du
 * jour, et il appelle le service de cryptographie pour signer la racine.
 * Le faire pendant une requete HTTP ferait attendre un utilisateur pour un
 * resultat qui ne l'interesse pas sur le moment.
 *
 * Le job est rejouable sans dommage : sceller deux fois la meme journee
 * recalcule la meme racine et remplace la signature, grace au
 * updateOrCreate du service. C'est indispensable, puisqu'une file peut
 * rejouer un job apres un incident.
 */
class ScellerJourneeProduction implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Le service de signature peut etre momentanement indisponible. */
    public int $backoff = 60;

    public function __construct(
        public readonly int $exploitationId,
        public readonly string $date,
    ) {}

    public function handle(ServiceMerkle $merkle): void
    {
        $racine = $merkle->scellerJournee($this->exploitationId, $this->date);

        Log::info('Journee de production scellee', [
            'exploitation_id' => $this->exploitationId,
            'date' => $this->date,
            'feuilles' => $racine->nombre_feuilles,
            'racine' => $racine->racine,
        ]);
    }

    /**
     * Un scellement rate doit se voir : sans racine signee, la journee
     * reste verifiable par la chaine HMAC, mais perd son sceau.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('Echec du scellement d\'une journee', [
            'exploitation_id' => $this->exploitationId,
            'date' => $this->date,
            'raison' => $exception->getMessage(),
        ]);
    }
}
