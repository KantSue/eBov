<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Intrant;
use App\Models\Production;
use App\Models\Traitement;
use App\Models\UniteProduction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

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

    public function indicateurs(int $exploitationId): array
    {
        return Cache::remember(
            self::cleCache($exploitationId),
            (int) config('ebov.cache_tableau_bord'),
            fn (): array => $this->calculer($exploitationId),
        );
    }

    private function calculer(int $exploitationId): array
    {
        $aujourdhui = Carbon::today()->toDateString();
        $debutMois = Carbon::today()->startOfMonth()->toDateString();

        return [
            'calcule_a' => now()->toIso8601String(),
            'troupeau' => $this->troupeau($exploitationId),
            'production' => $this->production($exploitationId, $aujourdhui, $debutMois),
            'production_quotidienne' => $this->productionQuotidienne($exploitationId),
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

    private function production(int $exploitationId, string $aujourdhui, string $debutMois): array
    {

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

            'moyenne_par_vache' => $vachesTraites > 0 ? round($litresJour / $vachesTraites, 2) : 0.0,
            'vaches_traites' => $vachesTraites,
        ];
    }

    private function productionQuotidienne(int $exploitationId, int $jours = 14): array
    {
        $debut = Carbon::today()->subDays($jours - 1);

        $lignes = Production::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->nonAnnulees()
            ->whereDate('date', '>=', $debut->toDateString())
            ->selectRaw('date, SUM(litres) as total, SUM(CASE WHEN lait_ecarte THEN litres ELSE 0 END) as ecartes')
            ->groupBy('date')
            ->get()
            ->mapWithKeys(fn ($ligne): array => [
                Carbon::parse($ligne->date)->toDateString() => [
                    'total' => (float) $ligne->total,
                    'ecartes' => (float) $ligne->ecartes,
                ],
            ]);

        return collect(range(0, $jours - 1))
            ->map(function (int $decalage) use ($debut, $lignes): array {
                $date = $debut->copy()->addDays($decalage)->toDateString();
                $total = $lignes[$date]['total'] ?? 0.0;
                $ecartes = $lignes[$date]['ecartes'] ?? 0.0;

                return [
                    'date' => $date,
                    'litres_collectables' => round($total - $ecartes, 2),
                    'litres_ecartes' => round($ecartes, 2),
                ];
            })
            ->all();
    }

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
            'integrite' => $this->integrite->toutEstIntact(
                $this->integrite->verifierToutesLesChaines($exploitationId),
            ),
        ];
    }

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
