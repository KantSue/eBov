<?php

namespace App\Services;

use App\Models\Campagne;
use App\Models\Depense;
use App\Models\Production;
use App\Models\Recette;

/**
 * Indicateurs financiers de l'exploitation.
 *
 * Le cahier des charges ne demande pas une comptabilite, mais la marge
 * simplifiee : recettes moins depenses. Le service y ajoute les deux
 * indicateurs calcules propres au projet, parce qu'un total de recettes ne
 * dit rien a un eleveur, alors qu'un cout de revient au litre lui dit s'il
 * doit renegocier son prix de collecte.
 */
class ServiceFinance
{
    /**
     * Marge simplifiee sur une periode, pour une exploitation.
     *
     * @return array{recettes: float, depenses: float, marge: float}
     */
    public function marge(int $exploitationId, ?string $debut = null, ?string $fin = null): array
    {
        $recettes = (float) Recette::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->whereIn('statut', ['emise', 'payee'])
            ->when($debut, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($fin, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->sum('montant');

        $depenses = (float) Depense::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->when($debut, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($fin, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->sum('montant');

        return [
            'recettes' => round($recettes, 2),
            'depenses' => round($depenses, 2),
            'marge' => round($recettes - $depenses, 2),
        ];
    }

    /**
     * Resultat d'une campagne, avec ses deux indicateurs calcules.
     *
     * cout_revient_litre : ce que coute reellement un litre produit. C'est
     * le chiffre qui dit si le prix de collecte couvre les charges.
     *
     * marge_par_litre : ce que rapporte chaque litre, charges deduites.
     * Negatif, il signale une campagne qu'il vaut mieux arreter.
     *
     * @return array{
     *     litres_produits: float,
     *     litres_collectables: float,
     *     litres_ecartes: float,
     *     recettes: float,
     *     depenses: float,
     *     marge: float,
     *     cout_revient_litre: float|null,
     *     marge_par_litre: float|null,
     *     taux_lait_ecarte: float
     * }
     */
    public function resultatCampagne(Campagne $campagne): array
    {
        // Les traites annulees sont exclues partout : une erreur de saisie
        // ne doit ni gonfler la production ni fausser le cout au litre.
        $produits = (float) Production::withoutGlobalScopes()
            ->where('campagne_id', $campagne->id)
            ->nonAnnulees()
            ->sum('litres');

        $ecartes = (float) Production::withoutGlobalScopes()
            ->where('campagne_id', $campagne->id)
            ->nonAnnulees()
            ->where('lait_ecarte', true)
            ->sum('litres');

        $collectables = $produits - $ecartes;

        $recettes = (float) Recette::withoutGlobalScopes()
            ->where('campagne_id', $campagne->id)
            ->whereIn('statut', ['emise', 'payee'])
            ->sum('montant');

        $depenses = (float) Depense::withoutGlobalScopes()
            ->where('campagne_id', $campagne->id)
            ->sum('montant');

        return [
            'litres_produits' => round($produits, 2),
            'litres_collectables' => round($collectables, 2),
            'litres_ecartes' => round($ecartes, 2),
            'recettes' => round($recettes, 2),
            'depenses' => round($depenses, 2),
            'marge' => round($recettes - $depenses, 2),
            // Rapporte au lait reellement vendable : le lait ecarte a coute
            // autant que les autres a produire, il doit donc peser sur le
            // cout de revient, pas disparaitre du calcul.
            'cout_revient_litre' => $collectables > 0 ? round($depenses / $collectables, 2) : null,
            'marge_par_litre' => $collectables > 0 ? round(($recettes - $depenses) / $collectables, 2) : null,
            'taux_lait_ecarte' => $produits > 0 ? round($ecartes / $produits * 100, 2) : 0.0,
        ];
    }

    /**
     * Repartition des charges par categorie : ou part l'argent.
     *
     * @return array<string, float>
     */
    public function depensesParCategorie(int $exploitationId, ?string $debut = null, ?string $fin = null): array
    {
        return Depense::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->when($debut, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($fin, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->selectRaw('categorie, SUM(montant) as total')
            ->groupBy('categorie')
            ->pluck('total', 'categorie')
            ->map(fn ($total) => round((float) $total, 2))
            ->all();
    }

    /**
     * Classement des campagnes par marge : repond a « quelles campagnes
     * presentent les meilleurs resultats ? ».
     *
     * @return list<array{campagne: string, marge: float, litres_collectables: float, marge_par_litre: float|null}>
     */
    public function classementCampagnes(int $exploitationId, int $limite = 5): array
    {
        return Campagne::withoutGlobalScopes()
            ->where('exploitation_id', $exploitationId)
            ->get()
            ->map(function (Campagne $campagne): array {
                $resultat = $this->resultatCampagne($campagne);

                return [
                    'campagne' => $campagne->nom,
                    'marge' => $resultat['marge'],
                    'litres_collectables' => $resultat['litres_collectables'],
                    'marge_par_litre' => $resultat['marge_par_litre'],
                ];
            })
            ->sortByDesc('marge')
            ->take($limite)
            ->values()
            ->all();
    }
}
