<?php

namespace App\Jobs;

use App\Services\ServiceMerkle;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ScellerJourneeProduction implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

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

    public function failed(Throwable $exception): void
    {
        Log::error('Echec du scellement d\'une journee', [
            'exploitation_id' => $this->exploitationId,
            'date' => $this->date,
            'raison' => $exception->getMessage(),
        ]);
    }
}
