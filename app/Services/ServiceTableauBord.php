<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Intrant;
use App\Models\Prediction;
use App\Models\Production;
use App\Models\Traitement;
use App\Models\UniteProduction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Indicateurs du tableau de bord.
 *
 * Ces chiffres coutent une dizaine d'agregations ; les recalculer a chaque
 * ouverture d'ecran serait du gaspillage puisqu'ils ne bougent qu'a la
 * saisie. Ils sont donc mis en cache par exploitation.
 *
 * La strategie d'invalidation est volontairement simple : une seule cle par
 * exploitation, purgee des qu'une production, une recette ou une depense
 * change (voir InvaliderCacheTableauBord). Un cache a cles multiples serait
 * plus fin, mais oublier d'en invalider une afficherait un chiffre faux, ce
 * qui est pire que de recalculer.
 */
class ServiceTableauBord
{
    public function __construct(
        private readonly ServiceFinance $finance,
        private readonly ServiceIntegrite $integrite,
    ) {}

    public static function cleCache(int $exploitationId): string
    {
        return "tableau-bord.{$exploitationId}";
    }

    public static function oublier(int $exploitationId): void
    {
        Cache::forget(self::cleCache($exploitationId));
    }

    /**
     * @return array<string, mixed>
     */
    public function indicateurs(int $exploitationId): array
    {
        return Cache::remember(
            self::cleCache($exploitationId),
            (int) config('ebov.cache_tableau_bord'),
            fn (): array => $this->calculer($exploitationId),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function calculer(int $exploitationId): array
    {
        $aujourdhui = Carbon::today()->toDateString();
        $debutMois = Carbon::today()->startOfMonth()->toDateString();

        return [
            'calcule_a' => now()->toIso8601String(),
            'troupeau' => $this->troupeau($exploitationId),
            'production' => $this->production($exploitationId, $aujourdhui, $debutMois),
            'campagnes_actives' => Campagne::withoutGlobalScopes()
                ->where('exploitation_id', $exploitationId)
                ->actives()
                ->count(),
            'unites_production' => UniteProduction::withoutGlobalScopes()
                ->where('exploitation_id', $exploitationId)
                ->where('etat', 'active')
                ->count(),
            'stocks' => $this->stocks($exploitationId),
            'finances' => $this->finance->marge($exploitationId, $debutMois),
            'depenses_par_categorie' => $this->finance->depensesParCategorie($exploitationId, $debutMois),
            'meilleures_campagnes' => $this->finance->classementCampagnes($exploitationId, 3),
            'alertes' => $this->alertes($exploitationId),
            'activites_recentes' => $this->activitesRecentes($exploitationId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function troupeau(int $exploitationId): array
    {
        $presents = Bovin::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->presents();

        return [
            'effectif' => (clone $presents)->count(),
            'en_lactation' => (clone $presents)->enLactation()->count(),
            'gestantes' => (clone $presents)->where('statut', 'gestante')->count(),
            'veaux' => (clone $presents)->where('statut', 'veau')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function production(int $exploitationId, string $aujourdhui, string $debutMois): array
    {
        // nonAnnulees() des le depart : une traite annulee ne doit
        // apparaitre dans aucun indicateur du tableau de bord.
        $base = fn () => Production::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->nonAnnulees();

        $litresJour = (float) $base()->whereDate('date', $aujourdhui)->sum('litres');
        $ecartesJour = (float) $base()->whereDate('date', $aujourdhui)->where('lait_ecarte', true)->sum('litres');

        $litresMois = (float) $base()->whereDate('date', '>=', $debutMois)->sum('litres');
        $vachesTraites = $base()->whereDate('date', $aujourdhui)->distinct('bovin_id')->count('bovin_id');

        return [
            'litres_aujourdhui' => round($litresJour, 2),
            'litres_collectables_aujourdhui' => round($litresJour - $ecartesJour, 2),
            'litres_ecartes_aujourdhui' => round($ecartesJour, 2),
            'litres_mois' => round($litresMois, 2),
            // Indicateur calcule : la moyenne par vache traite dit si une
            // baisse vient du troupeau ou d'une vache qui manque a l'appel.
            'moyenne_par_vache' => $vachesTraites > 0 ? round($litresJour / $vachesTraites, 2) : 0.0,
            'vaches_traites' => $vachesTraites,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stocks(int $exploitationId): array
    {
        $intrants = Intrant::withoutGlobalScopes()->where('exploitation_id', $exploitationId);

        return [
            'references' => (clone $intrants)->count(),
            'en_alerte' => (clone $intrants)->enAlerte()->count(),
            'valeur_estimee' => round((float) (clone $intrants)
                ->selectRaw('SUM(quantite_disponible * cout_unitaire_moyen) as valeur')
                ->value('valeur'), 2),
        ];
    }

    /**
     * Ce qui demande une action aujourd'hui.
     *
     * @return array<string, mixed>
     */
    private function alertes(int $exploitationId): array
    {
        $aujourdhui = Carbon::today()->toDateString();

        return [
            'stocks_critiques' => Intrant::withoutGlobalScopes()
                ->where('exploitation_id', $exploitationId)
                ->enAlerte()
                ->get(['id', 'nom', 'quantite_disponible', 'seuil_alerte', 'unite'])
                ->all(),
            'animaux_sous_delai_attente' => Traitement::withoutGlobalScopes()
                ->where('exploitation_id', $exploitationId)
                ->whereDate('fin_delai_attente', '>=', $aujourdhui)
                ->distinct('bovin_id')
                ->count('bovin_id'),
            'anomalies_production' => Prediction::withoutGlobalScopes()
                ->where('exploitation_id', $exploitationId)
                ->alertesEnAttente()
                ->count(),
            'integrite' => $this->integrite->toutEstIntact(
                $this->integrite->verifierToutesLesChaines($exploitationId),
            ),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function activitesRecentes(int $exploitationId, int $limite = 10): array
    {
        return Activite::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->with(['bovin:id,numero_boucle,nom', 'responsable:id,nom'])
            ->latest('date')
            ->latest('id')
            ->limit($limite)
            ->get()
            ->map(fn (Activite $activite): array => [
                'id' => $activite->id,
                'type' => $activite->type,
                'date' => $activite->date->toDateString(),
                'description' => $activite->description,
                'bovin' => $activite->bovin?->numero_boucle,
                'responsable' => $activite->responsable?->nom,
            ])
            ->all();
    }
}
