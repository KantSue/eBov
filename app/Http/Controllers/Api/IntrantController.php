<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IntrantRequest;
use App\Http\Requests\MouvementStockRequest;
use App\Http\Resources\IntrantResource;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Services\ServiceAudit;
use App\Services\ServiceStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Intrants et mouvements de stock.
 *
 * Toute modification de quantite passe par ServiceStock : le controleur ne
 * touche jamais a quantite_disponible lui-meme.
 */
class IntrantController extends Controller
{
    public function __construct(
        private readonly ServiceStock $stock,
        private readonly ServiceAudit $audit,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Intrant::class);

        $intrants = Intrant::query()
            ->when($request->string('recherche')->toString(), fn ($q, $terme) => $q
                ->where('nom', 'like', "%{$terme}%"))
            ->when($request->string('categorie')->toString(), fn ($q, $c) => $q->where('categorie', $c))
            ->when($request->boolean('en_alerte'), fn ($q) => $q->enAlerte())
            ->orderBy('nom')
            ->paginate($request->integer('par_page', 25))
            ->withQueryString();

        return IntrantResource::collection($intrants);
    }

    public function store(IntrantRequest $request): JsonResponse
    {
        $intrant = Intrant::create($request->validated());

        $this->audit->journaliser('creation', $intrant, null, $request->validated());

        return (new IntrantResource($intrant))->response()->setStatusCode(201);
    }

    public function show(Intrant $intrant): IntrantResource
    {
        $this->authorize('view', $intrant);

        return new IntrantResource($intrant);
    }

    public function update(IntrantRequest $request, Intrant $intrant): IntrantResource
    {
        $avant = $intrant->only(array_keys($request->validated()));

        $intrant->update($request->validated());

        $this->audit->journaliser('modification', $intrant, $avant, $request->validated());

        return new IntrantResource($intrant);
    }

    public function destroy(Intrant $intrant): JsonResponse
    {
        $this->authorize('delete', $intrant);

        $this->audit->journaliser('suppression', $intrant, $intrant->toArray());

        $intrant->delete();

        return response()->json(null, 204);
    }

    /**
     * Enregistre un mouvement de stock.
     *
     * Le refus pour stock insuffisant remonte en 409 depuis
     * StockInsuffisant : aucune gestion d'erreur ici, l'exception sait se
     * rendre elle-meme.
     */
    public function mouvement(MouvementStockRequest $request, Intrant $intrant): JsonResponse
    {
        $donnees = $request->validated();
        $quantite = (float) $donnees['quantite'];
        $options = array_intersect_key($donnees, array_flip([
            'campagne_id', 'activite_id', 'cout_unitaire', 'date', 'date_peremption', 'motif',
        ]));

        $mouvement = match ($donnees['type']) {
            'entree' => $this->stock->entrer($intrant, $quantite, $options),
            'sortie' => $this->stock->sortir($intrant, $quantite, $options),
            'ajustement' => $this->stock->ajuster($intrant, $quantite, $donnees['motif']),
            default => $this->stock->consommer($intrant, $quantite, $options),
        };

        return response()->json([
            'mouvement' => [
                'id' => $mouvement->id,
                'type' => $mouvement->type,
                'quantite' => (float) $mouvement->quantite,
                'quantite_apres' => (float) $mouvement->quantite_apres,
                'date' => $mouvement->date->toDateString(),
                'motif' => $mouvement->motif,
            ],
            'intrant' => new IntrantResource($intrant->refresh()),
        ], 201);
    }

    /**
     * Historique des mouvements d'un intrant.
     */
    public function mouvements(Request $request, Intrant $intrant): JsonResponse
    {
        $this->authorize('view', $intrant);

        $mouvements = MouvementStock::where('intrant_id', $intrant->id)
            ->with('auteur:id,nom')
            ->latest('date')
            ->latest('id')
            ->paginate($request->integer('par_page', 50));

        return response()->json($mouvements->through(fn (MouvementStock $m): array => [
            'id' => $m->id,
            'type' => $m->type,
            'quantite' => (float) $m->quantite,
            'effet' => $m->effetSurLeStock(),
            'quantite_apres' => (float) $m->quantite_apres,
            'cout_unitaire' => $m->cout_unitaire === null ? null : (float) $m->cout_unitaire,
            'date' => $m->date->toDateString(),
            'motif' => $m->motif,
            'auteur' => $m->auteur?->nom,
        ]));
    }
}
