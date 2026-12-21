<?php

namespace App\Services;

use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Depense;
use App\Models\PartAlimentation;
use App\Models\Production;
use App\Models\Recette;

class ServiceFinance
{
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

    public function resultatCampagne(Campagne $campagne): array
    {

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

            'cout_revient_litre' => $collectables > 0 ? round($depenses / $collectables, 2) : null,
            'marge_par_litre' => $collectables > 0 ? round(($recettes - $depenses) / $collectables, 2) : null,
            'taux_lait_ecarte' => $produits > 0 ? round($ecartes / $produits * 100, 2) : 0.0,
        ];
    }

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

    public function coutAlimentaireParAnimal(int $exploitationId, array $filtres = []): array
    {
        $filtrer = fn ($requete, string $table) => $requete
            ->where("$table.exploitation_id", $exploitationId)
            ->when($filtres['depuis'] ?? null, fn ($q, $d) => $q->whereDate("$table.date", '>=', $d))
            ->when($filtres['jusqua'] ?? null, fn ($q, $d) => $q->whereDate("$table.date", '<=', $d))
            ->when($filtres['campagne_id'] ?? null, fn ($q, $id) => $q->where("$table.campagne_id", $id))
            ->when($filtres['bovin_id'] ?? null, fn ($q, $id) => $q->where("$table.bovin_id", $id));
        $parAliment = $filtrer(PartAlimentation::withoutGlobalScopes(), 'parts_alimentation')
            ->leftJoin('intrants', 'intrants.id', '=', 'parts_alimentation.intrant_id')
            ->selectRaw('parts_alimentation.bovin_id, parts_alimentation.intrant_id, intrants.nom, intrants.unite,
                SUM(parts_alimentation.quantite) as quantite, SUM(parts_alimentation.cout) as cout')
            ->groupBy('parts_alimentation.bovin_id', 'parts_alimentation.intrant_id', 'intrants.nom', 'intrants.unite')
            ->get()
            ->groupBy('bovin_id');

        $litres = $filtrer(Production::withoutGlobalScopes(), 'productions')
            ->collectable()
            ->whereIn('bovin_id', $parAliment->keys())
            ->selectRaw('bovin_id, SUM(litres) as litres')
            ->groupBy('bovin_id')
            ->pluck('litres', 'bovin_id');

        $bovins = Bovin::withoutGlobalScopes()
            ->whereIn('id', $parAliment->keys())
            ->get(['id', 'numero_boucle', 'nom', 'statut'])
            ->keyBy('id');

        $animaux = $parAliment
            ->map(function ($lignes, $bovinId) use ($bovins, $litres): array {
                $cout = round((float) $lignes->sum('cout'), 2);
                $lait = round((float) ($litres[$bovinId] ?? 0), 2);
                $bovin = $bovins->get($bovinId);

                return [
                    'bovin' => [
                        'id' => (int) $bovinId,
                        'numero_boucle' => $bovin?->numero_boucle,
                        'nom' => $bovin?->nom,
                        'statut' => $bovin?->statut,
                    ],
                    'cout' => $cout,
                    'litres_collectables' => $lait,
                    'cout_par_litre' => $lait > 0 ? round($cout / $lait, 2) : null,
                    'aliments' => $lignes
                        ->map(fn ($ligne): array => [
                            'intrant_id' => $ligne->intrant_id === null ? null : (int) $ligne->intrant_id,
                            'nom' => $ligne->nom ?? 'Sans aliment de stock',
                            'unite' => $ligne->unite,
                            'quantite' => $ligne->quantite === null ? null : round((float) $ligne->quantite, 2),
                            'cout' => round((float) $ligne->cout, 2),
                        ])
                        ->sortByDesc('cout')
                        ->values()
                        ->all(),
                ];
            })
            ->sortByDesc('cout')
            ->values();

        $coutTotal = round((float) $animaux->sum('cout'), 2);
        $litresTotal = round((float) $animaux->sum('litres_collectables'), 2);

        return [
            'animaux' => $animaux->all(),
            'total' => [
                'cout' => $coutTotal,
                'litres_collectables' => $litresTotal,
                'cout_par_litre' => $litresTotal > 0 ? round($coutTotal / $litresTotal, 2) : null,
            ],
        ];
    }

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
