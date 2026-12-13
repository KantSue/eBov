<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductionRequest;
use App\Http\Resources\ProductionResource;
use App\Models\Bovin;
use App\Models\Campagne;
use App\Models\Production;
use App\Services\ServiceProduction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Traites du matin et du soir.
 *
 * Pas de update ni de destroy : une traite est scellee. La correction passe
 * par annuler(), qui laisse la ligne en place et explique pourquoi elle ne
 * compte plus.
 */
class ProductionController extends Controller
{
    public function __construct(private readonly ServiceProduction $productions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Production::class);

        $productions = Production::query()
            ->with(['bovin:id,numero_boucle,nom', 'trayeur:id,nom'])
            ->when($request->date('date'), fn ($q, $date) => $q->whereDate('date', $date))
            ->when($request->integer('bovin_id'), fn ($q, $id) => $q->where('bovin_id', $id))
            ->when($request->integer('campagne_id'), fn ($q, $id) => $q->where('campagne_id', $id))
            ->when($request->boolean('seulement_collectable'), fn ($q) => $q->collectable())
            ->latest('date')
            ->latest('id')
            ->paginate($request->integer('par_page', 50))
            ->withQueryString();

        return ProductionResource::collection($productions);
    }

    /**
     * Saisie d'une traite. Le service decide seul si le lait doit etre
     * ecarte : le trayeur ne peut pas passer outre.
     */
    public function store(ProductionRequest $request): JsonResponse
    {
        $campagne = Campagne::findOrFail($request->validated('campagne_id'));
        $bovin = Bovin::findOrFail($request->validated('bovin_id'));

        $production = $this->productions->enregistrer($campagne, $bovin, $request->validated());

        return response()->json(
            new ProductionResource($production->load('bovin')),
            201,
        );
    }

    public function show(Production $production): ProductionResource
    {
        $this->authorize('view', $production);

        return new ProductionResource($production->load(['bovin', 'trayeur', 'racineMerkle']));
    }

    /**
     * Annule une traite erronee sans la supprimer.
     */
    public function annuler(Request $request, Production $production): ProductionResource
    {
        $this->authorize('annuler', $production);

        $donnees = $request->validate([
            'motif' => ['required', 'string', 'max:150'],
        ]);

        return new ProductionResource(
            $this->productions->annuler($production, $donnees['motif']),
        );
    }

    /**
     * Volume collectable d'une journee : ce que l'eleveur peut reellement
     * livrer, lait ecarte deduit.
     */
    public function volumeDuJour(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Production::class);

        $date = $request->date('date')?->toDateString() ?? now()->toDateString();

        return response()->json([
            'date' => $date,
            'litres_collectables' => $this->productions->volumeCollectable(
                (int) $request->user()->exploitation_id,
                $date,
            ),
        ]);
    }
}
