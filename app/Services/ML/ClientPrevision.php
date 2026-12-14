<?php

namespace App\Services\ML;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client du microservice Python d'apprentissage automatique.
 *
 * Laravel n'apprend rien et ne predit rien : il rassemble l'historique,
 * l'envoie, et range les reponses dans la table predictions. Separer ainsi
 * les deux mondes a trois avantages concrets :
 *  - le modele se reentraine sans toucher a l'application ;
 *  - une version de modele se remplace sans migration ;
 *  - si le service tombe, la gestion de l'exploitation continue.
 *
 * Ce dernier point gouverne la conception de cette classe : aucune methode
 * ne leve d'exception vers l'appelant. Une prevision absente est une gene,
 * pas une panne ; empecher un trayeur de saisir sa traite parce qu'un
 * service de prevision ne repond pas serait disproportionne.
 */
class ClientPrevision
{
    public function __construct(
        private readonly bool $actif,
        private readonly string $url,
        private readonly int $timeout = 15,
        private readonly ?string $jeton = null,
    ) {}

    public function estActif(): bool
    {
        return $this->actif;
    }

    /**
     * Previsions de production pour un ensemble d'animaux.
     *
     * @param  list<array<string, mixed>>  $animaux  bovin_id, age_mois, race,
     *                                               jours_lactation,
     *                                               rang_lactation, historique
     * @return array{version_modele: string|null, predictions: list<array<string, mixed>>}
     */
    public function prevoirProduction(array $animaux, int $horizonJours = 7): array
    {
        return $this->appeler('/prevoir/production', [
            'animaux' => $animaux,
            'horizon_jours' => $horizonJours,
        ]);
    }

    /**
     * Detection des baisses anormales sur des traites deja observees.
     *
     * @param  list<array<string, mixed>>  $observations  bovin_id, date, litres,
     *                                                    litres_attendus
     * @return array{version_modele: string|null, predictions: list<array<string, mixed>>}
     */
    public function detecterAnomalies(array $observations): array
    {
        return $this->appeler('/detecter/anomalies', ['observations' => $observations]);
    }

    /**
     * Date estimee d'epuisement de chaque intrant.
     *
     * @param  list<array<string, mixed>>  $intrants  intrant_id,
     *                                                quantite_disponible,
     *                                                consommations
     * @return array{version_modele: string|null, predictions: list<array<string, mixed>>}
     */
    public function prevoirRuptures(array $intrants, int $horizonJours = 30): array
    {
        return $this->appeler('/prevoir/rupture', [
            'intrants' => $intrants,
            'horizon_jours' => $horizonJours,
        ]);
    }

    /**
     * Classement du troupeau par rentabilite.
     *
     * Le prix du litre est transmis plutot que fixe dans le service : il
     * change d'une exploitation a l'autre et d'une saison a l'autre, et une
     * marge calculee sur un prix perime ne vaut rien.
     *
     * @param  list<array<string, mixed>>  $vaches  bovin_id, numero_boucle, race,
     *                                              rang_lactation, jours_lactation,
     *                                              jours_en_production,
     *                                              litres_collectables, litres_ecartes,
     *                                              cout_soins, cout_alimentation,
     *                                              amortissement
     * @return array{version_modele: string|null, predictions: list<array<string, mixed>>}
     */
    public function analyserRentabilite(array $vaches, float $prixLitre, int $joursPeriode = 90): array
    {
        return $this->appeler('/analyser/rentabilite', [
            'vaches' => $vaches,
            'prix_litre' => $prixLitre,
            'jours_periode' => $joursPeriode,
        ]);
    }

    /**
     * Etat du service, pour l'afficher honnetement dans l'interface plutot
     * que de laisser croire a un modele qui tourne alors qu'il est eteint.
     *
     * @return array{actif: bool, joignable: bool, version_modele: string|null}
     */
    public function sante(): array
    {
        if (! $this->actif) {
            return ['actif' => false, 'joignable' => false, 'version_modele' => null];
        }

        try {
            $reponse = $this->requete()->get($this->url.'/sante');
        } catch (ConnectionException) {
            return ['actif' => true, 'joignable' => false, 'version_modele' => null];
        }

        return [
            'actif' => true,
            'joignable' => $reponse->successful(),
            'version_modele' => $reponse->json('version_modele'),
        ];
    }

    /**
     * @param  array<string, mixed>  $corps
     * @return array{version_modele: string|null, predictions: list<array<string, mixed>>}
     */
    private function appeler(string $chemin, array $corps): array
    {
        $vide = ['version_modele' => null, 'predictions' => []];

        if (! $this->actif) {
            return $vide;
        }

        try {
            $reponse = $this->requete()->post($this->url.$chemin, $corps);
        } catch (ConnectionException $e) {
            Log::warning('Service de prevision injoignable', [
                'chemin' => $chemin,
                'raison' => $e->getMessage(),
            ]);

            return $vide;
        }

        if ($reponse->failed()) {
            Log::warning('Service de prevision en erreur', [
                'chemin' => $chemin,
                'statut' => $reponse->status(),
            ]);

            return $vide;
        }

        return [
            'version_modele' => $reponse->json('version_modele'),
            'predictions' => $reponse->json('predictions', []),
        ];
    }

    private function requete(): PendingRequest
    {
        $requete = Http::timeout($this->timeout)
            ->connectTimeout(2)
            ->acceptJson()
            ->asJson();

        return $this->jeton === null ? $requete : $requete->withToken($this->jeton);
    }
}
