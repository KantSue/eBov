<?php

namespace App\Jobs;

use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\Prediction;
use App\Services\ML\ClientPrevision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

/**
 * Estime la date a laquelle chaque intrant sera epuise.
 *
 * Le seuil d'alerte classique previent trop tard : il se declenche quand le
 * stock est deja bas, alors qu'une commande d'aliment met une semaine a
 * arriver. La prevision repond a la bonne question, « quand faut-il
 * commander ? », et non « reste-t-il peu ? ».
 */
class PrevoirRupturesStock implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** Jours de consommation observee transmis au modele. */
    private const PROFONDEUR_HISTORIQUE = 60;

    public function __construct(public readonly int $exploitationId) {}

    public function handle(ClientPrevision $client): void
    {
        $intrants = $this->preparerIntrants();

        if ($intrants === []) {
            return;
        }

        $horizon = (int) config('ebov.ml.horizon_rupture_jours');

        $reponse = $client->estActif()
            ? $client->prevoirRuptures($intrants, 30)
            : ['version_modele' => null, 'predictions' => []];

        // Sans service, une moyenne glissante suffit a donner une date.
        $predictions = $reponse['predictions'] !== []
            ? $reponse['predictions']
            : $this->estimationLineaire($intrants);

        foreach ($predictions as $prediction) {
            if (($prediction['jours_restants'] ?? null) === null) {
                continue;
            }

            Prediction::withoutGlobalScopes()->updateOrCreate(
                [
                    'exploitation_id' => $this->exploitationId,
                    'type' => 'rupture_stock',
                    'intrant_id' => $prediction['intrant_id'],
                    'date_prevue' => Carbon::parse($prediction['date_rupture'])->startOfDay(),
                ],
                [
                    'valeur_predite' => $prediction['jours_restants'],
                    'score' => $prediction['score'] ?? null,
                    'version_modele' => $reponse['version_modele'],
                    'anomalie' => $prediction['jours_restants'] <= $horizon,
                ],
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function preparerIntrants(): array
    {
        $depuis = Carbon::today()->subDays(self::PROFONDEUR_HISTORIQUE)->toDateString();

        return Intrant::withoutGlobalScopes()
            ->where('exploitation_id', $this->exploitationId)
            ->get()
            ->map(function (Intrant $intrant) use ($depuis): array {
                $consommations = MouvementStock::withoutGlobalScopes()
                    ->where('intrant_id', $intrant->id)
                    ->whereIn('type', Intrant::MOUVEMENTS_SORTANTS)
                    ->whereDate('date', '>=', $depuis)
                    ->selectRaw('date, SUM(quantite) as quantite')
                    ->groupBy('date')
                    ->orderBy('date')
                    ->get()
                    ->map(fn ($ligne): array => [
                        'date' => Carbon::parse($ligne->date)->toDateString(),
                        'quantite' => (float) $ligne->quantite,
                    ])
                    ->all();

                return [
                    'intrant_id' => $intrant->id,
                    'nom' => $intrant->nom,
                    'quantite_disponible' => (float) $intrant->quantite_disponible,
                    'consommations' => $consommations,
                ];
            })
            ->filter(fn (array $intrant): bool => $intrant['consommations'] !== [])
            ->values()
            ->all();
    }

    /**
     * Repli sans modele : consommation moyenne par jour sur la periode
     * observee, puis division du stock restant.
     *
     * @param  list<array<string, mixed>>  $intrants
     * @return list<array<string, mixed>>
     */
    private function estimationLineaire(array $intrants): array
    {
        $predictions = [];

        foreach ($intrants as $intrant) {
            $total = array_sum(array_column($intrant['consommations'], 'quantite'));
            $moyenneParJour = $total / self::PROFONDEUR_HISTORIQUE;

            if ($moyenneParJour <= 0) {
                continue;
            }

            $jours = (int) floor($intrant['quantite_disponible'] / $moyenneParJour);

            $predictions[] = [
                'intrant_id' => $intrant['intrant_id'],
                'jours_restants' => $jours,
                'date_rupture' => Carbon::today()->addDays($jours)->toDateString(),
                'score' => null,
            ];
        }

        return $predictions;
    }
}
