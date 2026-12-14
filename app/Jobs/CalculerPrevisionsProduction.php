<?php

namespace App\Jobs;

use App\Models\Bovin;
use App\Models\Prediction;
use App\Models\Production;
use App\Services\ML\ClientPrevision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Demande au service Python les litres attendus de chaque vache en
 * lactation, puis range les reponses dans la table predictions.
 *
 * Laravel prepare les variables d'entree et rien de plus : age, race, rang
 * et jours de lactation, plus l'historique recent. Ce sont les facteurs qui
 * gouvernent une courbe de lactation ; le modele se charge d'en tirer une
 * forme.
 *
 * Le job ne fait rien si le service est eteint : la plateforme doit rester
 * utilisable sans lui, c'est une aide a la decision, pas une dependance.
 */
class CalculerPrevisionsProduction implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** Jours d'historique transmis au modele. */
    private const PROFONDEUR_HISTORIQUE = 30;

    public function __construct(
        public readonly int $exploitationId,
        public readonly int $horizonJours = 7,
    ) {}

    public function handle(ClientPrevision $client): void
    {
        if (! $client->estActif()) {
            return;
        }

        $animaux = $this->preparerAnimaux();

        if ($animaux === []) {
            return;
        }

        $reponse = $client->prevoirProduction($animaux, $this->horizonJours);

        if ($reponse['predictions'] === []) {
            return;
        }

        $this->enregistrer($reponse['predictions'], $reponse['version_modele']);

        Log::info('Previsions de production enregistrees', [
            'exploitation_id' => $this->exploitationId,
            'nombre' => count($reponse['predictions']),
            'version_modele' => $reponse['version_modele'],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function preparerAnimaux(): array
    {
        $depuis = Carbon::today()->subDays(self::PROFONDEUR_HISTORIQUE)->toDateString();

        return Bovin::withoutGlobalScopes()
            ->where('exploitation_id', $this->exploitationId)
            ->enLactation()
            ->get()
            ->map(function (Bovin $bovin) use ($depuis): array {
                $historique = Production::withoutGlobalScopes()
                    ->where('bovin_id', $bovin->id)
                    ->whereDate('date', '>=', $depuis)
                    ->orderBy('date')
                    ->get(['date', 'moment', 'litres'])
                    ->map(fn (Production $p): array => [
                        'date' => $p->date->toDateString(),
                        'moment' => $p->moment,
                        'litres' => (float) $p->litres,
                    ])
                    ->all();

                return [
                    'bovin_id' => $bovin->id,
                    'race' => $bovin->race,
                    'age_mois' => $bovin->ageEnMois(),
                    'rang_lactation' => $bovin->rang_lactation,
                    'jours_lactation' => $bovin->joursDeLactation(),
                    'historique' => $historique,
                ];
            })
            // Sans historique, le modele n'a rien sur quoi s'appuyer : on
            // evite de lui faire produire un chiffre inventable.
            ->filter(fn (array $animal): bool => $animal['historique'] !== [])
            ->values()
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $predictions
     */
    private function enregistrer(array $predictions, ?string $version): void
    {
        DB::transaction(function () use ($predictions, $version): void {
            foreach ($predictions as $prediction) {
                // updateOrCreate : rejouer le job remplace la prevision du
                // jour au lieu d'en empiler une seconde.
                Prediction::withoutGlobalScopes()->updateOrCreate(
                    [
                        'exploitation_id' => $this->exploitationId,
                        'type' => 'production',
                        'bovin_id' => $prediction['bovin_id'],
                        'date_prevue' => Carbon::parse($prediction['date_prevue'])->startOfDay(),
                    ],
                    [
                        'valeur_predite' => $prediction['litres_prevus'],
                        'score' => $prediction['score'] ?? null,
                        'version_modele' => $version,
                    ],
                );
            }
        });
    }
}
