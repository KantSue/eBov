<?php

namespace App\Jobs;

use App\Models\Bovin;
use App\Models\MouvementStock;
use App\Models\Prediction;
use App\Models\Production;
use App\Models\Recette;
use App\Models\Traitement;
use App\Services\ML\ClientPrevision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Classe le troupeau par rentabilite et designe les betes a surveiller.
 *
 * C'est la question qu'un eleveur ne peut pas trancher de tete : une vache
 * coute son alimentation tous les jours, qu'elle produise ou non, et une
 * bete qui mange sa propre marge pendant une lactation entiere represente
 * une perte seche que rien ne signale dans les comptes globaux. Le
 * troupeau est rentable, donc tout va bien, et personne ne voit les trois
 * animaux qui tirent les autres vers le bas.
 *
 * Laravel rassemble les chiffres, le service Python calcule la marge puis
 * segmente le troupeau. La repartition est la meme que pour les trois
 * autres usages : rien n'est appris ici.
 */
class AnalyserRentabiliteBovins implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** Periode observee : une vache se juge sur un trimestre, pas sur un jour. */
    private const JOURS_PERIODE = 90;

    /**
     * Duree d'amortissement du prix d'achat, en annees.
     *
     * Une vache laitiere reste productive six a huit ans. Ignorer cet
     * amortissement ferait passer une bete achetee cher pour aussi
     * rentable qu'une bete nee sur l'exploitation.
     */
    private const ANNEES_AMORTISSEMENT = 7;

    public function __construct(
        public readonly int $exploitationId,
        public readonly ?float $prixLitre = null,
    ) {}

    public function handle(ClientPrevision $client): void
    {
        if (! $client->estActif()) {
            return;
        }

        $debut = Carbon::today()->subDays(self::JOURS_PERIODE);
        $prixLitre = $this->prixLitre ?? $this->prixMoyenDuLitre($debut);

        // Sans prix de vente, la marge n'existe pas. Mieux vaut ne rien
        // annoncer que de publier un classement fonde sur un prix invente.
        if ($prixLitre <= 0.0) {
            return;
        }

        $vaches = $this->preparerVaches($debut);

        if ($vaches === []) {
            return;
        }

        $reponse = $client->analyserRentabilite($vaches, $prixLitre, self::JOURS_PERIODE);

        if ($reponse['predictions'] === []) {
            return;
        }

        $this->enregistrer($reponse['predictions'], $reponse['version_modele']);
    }

    /**
     * Prix moyen reellement obtenu au litre sur la periode.
     *
     * Il est lu dans les ventes et non dans une configuration : c'est le
     * prix que la laiterie a paye, pas celui qu'on esperait.
     */
    private function prixMoyenDuLitre(Carbon $debut): float
    {
        $ventes = Recette::withoutGlobalScopes()
            ->where('exploitation_id', $this->exploitationId)
            ->where('type', 'lait')
            ->whereIn('statut', ['emise', 'payee'])
            ->whereDate('date', '>=', $debut->toDateString())
            ->selectRaw('SUM(montant) as montant, SUM(quantite) as quantite')
            ->first();

        $quantite = (float) ($ventes->quantite ?? 0.0);

        return $quantite > 0.0 ? (float) $ventes->montant / $quantite : 0.0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function preparerVaches(Carbon $debut): array
    {
        $bovins = Bovin::withoutGlobalScopes()
            ->where('exploitation_id', $this->exploitationId)
            ->enLactation()
            ->get();

        if ($bovins->isEmpty()) {
            return [];
        }

        $productions = $this->productionsParBovin($bovins->pluck('id'), $debut);
        $soins = $this->soinsParBovin($bovins->pluck('id'), $debut);
        $rationParVacheEtParJour = $this->rationParVacheEtParJour($debut, $bovins->count());

        return $bovins
            ->map(function (Bovin $bovin) use ($productions, $soins, $rationParVacheEtParJour): array {
                $production = $productions->get($bovin->id);
                $jours = (int) ($production->jours ?? 0);

                return [
                    'bovin_id' => $bovin->id,
                    'numero_boucle' => $bovin->numero_boucle,
                    'race' => $bovin->race,
                    'rang_lactation' => $bovin->rang_lactation,
                    'jours_lactation' => $bovin->joursDeLactation() ?? 1,
                    'jours_en_production' => $jours,
                    'litres_collectables' => (float) ($production->collectables ?? 0.0),
                    'litres_ecartes' => (float) ($production->ecartes ?? 0.0),
                    'cout_soins' => (float) ($soins[$bovin->id] ?? 0.0),
                    // La ration n'est pas pesee par animal : on impute la
                    // consommation du troupeau au prorata des jours de
                    // presence en production. C'est une approximation, et
                    // elle est la meme pour toutes les vaches, donc elle ne
                    // fausse pas la comparaison entre elles.
                    'cout_alimentation' => round($rationParVacheEtParJour * $jours, 2),
                    'amortissement' => $this->amortissement($bovin),
                ];
            })
            // Une vache sans aucune traite sur le trimestre n'est pas une
            // vache peu rentable : c'est une vache qui vient de veler, ou
            // qui a change d'unite. La juger serait une fausse alerte.
            ->filter(fn (array $vache): bool => $vache['jours_en_production'] > 0)
            ->values()
            ->all();
    }

    /**
     * Litres collectables, litres ecartes et jours trais, par animal.
     *
     * @param  Collection<int, int>  $bovinIds
     * @return Collection<int, object>
     */
    private function productionsParBovin(Collection $bovinIds, Carbon $debut): Collection
    {
        return Production::withoutGlobalScopes()
            ->whereIn('bovin_id', $bovinIds)
            ->nonAnnulees()
            ->whereDate('date', '>=', $debut->toDateString())
            ->selectRaw('bovin_id')
            ->selectRaw('COUNT(DISTINCT date) as jours')
            ->selectRaw('SUM(CASE WHEN lait_ecarte = 0 THEN litres ELSE 0 END) as collectables')
            ->selectRaw('SUM(CASE WHEN lait_ecarte = 1 THEN litres ELSE 0 END) as ecartes')
            ->groupBy('bovin_id')
            ->get()
            ->keyBy('bovin_id');
    }

    /**
     * @param  Collection<int, int>  $bovinIds
     * @return array<int, float>
     */
    private function soinsParBovin(Collection $bovinIds, Carbon $debut): array
    {
        return Traitement::withoutGlobalScopes()
            ->whereIn('bovin_id', $bovinIds)
            ->whereDate('date', '>=', $debut->toDateString())
            ->groupBy('bovin_id')
            ->selectRaw('bovin_id, SUM(cout) as cout')
            ->pluck('cout', 'bovin_id')
            ->map(fn ($cout): float => (float) $cout)
            ->all();
    }

    /**
     * Cout d'alimentation du troupeau ramene a une vache et a une journee.
     */
    private function rationParVacheEtParJour(Carbon $debut, int $nombreDeVaches): float
    {
        if ($nombreDeVaches === 0) {
            return 0.0;
        }

        $cout = (float) MouvementStock::withoutGlobalScopes()
            ->where('exploitation_id', $this->exploitationId)
            ->whereIn('type', ['sortie', 'consommation'])
            ->whereDate('date', '>=', $debut->toDateString())
            ->selectRaw('SUM(quantite * COALESCE(cout_unitaire, 0)) as cout')
            ->value('cout');

        return $cout / ($nombreDeVaches * self::JOURS_PERIODE);
    }

    /**
     * Part du prix d'achat imputable a la periode observee.
     */
    private function amortissement(Bovin $bovin): float
    {
        if ($bovin->prix_acquisition === null) {
            return 0.0;
        }

        $parJour = (float) $bovin->prix_acquisition / (self::ANNEES_AMORTISSEMENT * 365);

        return round($parJour * self::JOURS_PERIODE, 2);
    }

    /**
     * @param  list<array<string, mixed>>  $predictions
     */
    private function enregistrer(array $predictions, ?string $version): void
    {
        $aujourdhui = Carbon::today();

        DB::transaction(function () use ($predictions, $version, $aujourdhui): void {
            foreach ($predictions as $prediction) {
                Prediction::withoutGlobalScopes()->updateOrCreate(
                    [
                        'exploitation_id' => $this->exploitationId,
                        'type' => 'rentabilite',
                        'bovin_id' => $prediction['bovin_id'],
                        'date_prevue' => $aujourdhui,
                    ],
                    [
                        'valeur_predite' => $prediction['marge_par_jour'],
                        'score' => $prediction['score'] ?? null,
                        'anomalie' => (bool) ($prediction['a_surveiller'] ?? false),
                        'version_modele' => $version,
                        // Le detail porte ce qu'un nombre ne dit pas : le
                        // motif, sans lequel l'eleveur ne peut rien decider.
                        'detail' => $prediction,
                    ],
                );
            }
        });
    }
}
