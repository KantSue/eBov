<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CampagneRequest;
use App\Http\Resources\CampagneResource;
use App\Models\Campagne;
use App\Services\ServiceAudit;
use App\Services\ServiceFinance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Cycles de production.
 */
class CampagneController extends Controller
{
    public function __construct(
        private readonly ServiceFinance $finance,
        private readonly ServiceAudit $audit,
    ) {
        $this->authorizeResource(Campagne::class, 'campagne');
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $campagnes = Campagne::query()
            ->with('uniteProduction:id,code,nom')
            ->withCount(['productions', 'activites'])
            ->when($request->string('statut')->toString(), fn ($q, $s) => $q->where('statut', $s))
            ->when($request->integer('unite_production_id'), fn ($q, $id) => $q
                ->where('unite_production_id', $id))
            ->latest('date_debut')
            ->paginate($request->integer('par_page', 25))
            ->withQueryString();

        return CampagneResource::collection($campagnes);
    }

    public function store(CampagneRequest $request): JsonResponse
    {
        $campagne = Campagne::create($request->validated());

        $this->audit->journaliser('creation', $campagne, null, $request->validated());

        return response()->json(new CampagneResource($campagne->load('uniteProduction')), 201);
    }

    public function show(Campagne $campagne): CampagneResource
    {
        return new CampagneResource($campagne->load('uniteProduction')->loadCount(['productions', 'activites']));
    }

    public function update(CampagneRequest $request, Campagne $campagne): CampagneResource
    {
        $avant = $campagne->only(array_keys($request->validated()));

        $campagne->update($request->validated());

        $this->audit->journaliser('modification', $campagne, $avant, $request->validated());

        return new CampagneResource($campagne->load('uniteProduction'));
    }

    public function destroy(Campagne $campagne): JsonResponse
    {
        $this->audit->journaliser('suppression', $campagne, $campagne->toArray());

        $campagne->delete();

        return response()->json(null, 204);
    }

    /**
     * Cloture une campagne : elle n'accepte plus de saisie, et ses chiffres
     * deviennent definitifs.
     */
    public function cloturer(Campagne $campagne): CampagneResource
    {
        $this->authorize('cloturer', $campagne);

        $campagne->update([
            'statut' => 'cloturee',
            'date_fin_reelle' => now()->toDateString(),
        ]);

        $this->audit->journaliser('modification', $campagne, ['statut' => 'en_cours'], ['statut' => 'cloturee']);

        return new CampagneResource($campagne);
    }

    /**
     * Resultats d'une campagne, avec le cout de revient au litre et la
     * marge par litre.
     */
    public function resultats(Campagne $campagne): JsonResponse
    {
        $this->authorize('voirResultatsFinanciers', $campagne);

        return response()->json([
            'campagne' => new CampagneResource($campagne),
            'resultats' => $this->finance->resultatCampagne($campagne),
        ]);
    }
}
