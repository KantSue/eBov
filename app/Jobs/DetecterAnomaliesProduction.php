<?php

namespace App\Jobs;

use App\Events\AnomalieProductionDetectee;
use App\Models\Prediction;
use App\Models\Production;
use App\Services\ML\ClientPrevision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

/**
 * Compare ce que le modele avait annonce a ce que les vaches ont reellement
 * donne, et signale les ecarts anormaux.
 *
 * Le lait ecarte est exclu de la comparaison : une vache sous traitement
 * produit normalement, c'est sa collecte qui est interrompue. L'inclure
 * genererait une alerte sanitaire a chaque soin, c'est-a-dire du bruit
 * exactement la ou l'on veut du signal.
 */
class DetecterAnomaliesProduction implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly int $exploitationId,
        public readonly ?string $date = null,
    ) {}

    public function handle(ClientPrevision $client): void
    {
        $date = $this->date ?? Carbon::yesterday()->toDateString();

        $observations = $this->rapprocher($date);

        if ($observations === []) {
            return;
        }

        $reponse = $client->estActif()
            ? $client->detecterAnomalies($observations)
            : ['version_modele' => null, 'predictions' => []];

        // Sans service de prevision, un seuil simple prend le relais : mieux
        // vaut une regle grossiere qu'aucune surveillance.
        $anomalies = $reponse['predictions'] !== []
            ? $reponse['predictions']
            : $this->anomaliesParSeuil($observations);

        foreach ($anomalies as $anomalie) {
            if (! ($anomalie['anomalie'] ?? false)) {
                continue;
            }

            $prediction = Prediction::withoutGlobalScopes()
                ->where('exploitation_id', $this->exploitationId)
                ->where('type', 'production')
                ->where('bovin_id', $anomalie['bovin_id'])
                ->whereDate('date_prevue', $date)
                ->first();

            if ($prediction === null) {
                continue;
            }

            $prediction->forceFill([
                'valeur_observee' => $anomalie['litres'],
                'anomalie' => true,
                'score' => $anomalie['score'] ?? $prediction->score,
                'version_modele' => $reponse['version_modele'] ?? $prediction->version_modele,
            ])->save();

            AnomalieProductionDetectee::dispatch($prediction);
        }
    }

    /**
     * Rapproche previsions et traites reellement enregistrees.
     *
     * @return list<array<string, mixed>>
     */
    private function rapprocher(string $date): array
    {
        $previsions = Prediction::withoutGlobalScopes()
            ->where('exploitation_id', $this->exploitationId)
            ->where('type', 'production')
            ->whereDate('date_prevue', $date)
            ->where('anomalie', false)
            ->get()
            ->keyBy('bovin_id');

        if ($previsions->isEmpty()) {
            return [];
        }

        return Production::withoutGlobalScopes()
            ->where('exploitation_id', $this->exploitationId)
            ->whereDate('date', $date)
            ->where('lait_ecarte', false)
            ->whereIn('bovin_id', $previsions->keys())
            ->selectRaw('bovin_id, SUM(litres) as litres')
            ->groupBy('bovin_id')
            ->get()
            ->map(fn ($ligne): array => [
                'bovin_id' => (int) $ligne->bovin_id,
                'date' => $date,
                'litres' => (float) $ligne->litres,
                'litres_attendus' => (float) $previsions[$ligne->bovin_id]->valeur_predite,
            ])
            ->all();
    }

    /**
     * Repli sans modele : une baisse superieure au seuil configure est
     * signalee.
     *
     * @param  list<array<string, mixed>>  $observations
     * @return list<array<string, mixed>>
     */
    private function anomaliesParSeuil(array $observations): array
    {
        $seuil = (float) config('ebov.ml.seuil_anomalie');

        return array_values(array_map(
            fn (array $o): array => $o + [
                'anomalie' => $o['litres_attendus'] > 0
                    && ($o['litres_attendus'] - $o['litres']) / $o['litres_attendus'] >= $seuil,
                'score' => null,
            ],
            $observations,
        ));
    }
}
