<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TraitementRequest;
use App\Http\Resources\ProductionResource;
use App\Http\Resources\TraitementResource;
use App\Models\Bovin;
use App\Models\Traitement;
use App\Services\ServiceTraitement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Module specialise : suivi sanitaire.
 *
 * Comme les traites, les traitements sont immuables : ni update, ni destroy.
 */
class TraitementController extends Controller
{
    public function __construct(private readonly ServiceTraitement $traitements) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Traitement::class);

        $traitements = Traitement::query()
            ->with(['bovin:id,numero_boucle,nom', 'intrant:id,nom,unite', 'auteur:id,nom'])
            ->when($request->integer('bovin_id'), fn ($q, $id) => $q->where('bovin_id', $id))
            ->when($request->date('date_debut'), fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($request->date('date_fin'), fn ($q, $d) => $q->whereDate('date', '<=', $d))
            // Animaux dont le lait est actuellement ecarte : la question que
            // se pose l'eleveur au moment de remplir le bidon.
            ->when($request->boolean('sous_delai_attente'), fn ($q) => $q
                ->whereDate('fin_delai_attente', '>=', now()->toDateString()))
            ->latest('date')
            ->latest('id')
            ->paginate($request->integer('par_page', 25))
            ->withQueryString();

        return TraitementResource::collection($traitements);
    }

    /**
     * Enregistre un soin : traitement, sortie de stock et depense en une
     * seule transaction.
     */
    public function store(TraitementRequest $request): JsonResponse
    {
        $bovin = Bovin::findOrFail($request->validated('bovin_id'));

        $traitement = $this->traitements->enregistrer($bovin, $request->validated());

        return response()->json([
            'donnees' => new TraitementResource($traitement->load(['bovin', 'intrant'])),
            // Traites deja saisies dans le delai : ce lait est peut-etre
            // deja parti chez le collecteur, l'eleveur doit le savoir tout
            // de suite.
            'productions_a_risque' => ProductionResource::collection(
                $this->traitements->productionsARisque($traitement),
            ),
        ], 201);
    }

    public function show(Traitement $traitement): TraitementResource
    {
        $this->authorize('view', $traitement);

        return new TraitementResource($traitement->load(['bovin', 'intrant', 'auteur']));
    }
}
