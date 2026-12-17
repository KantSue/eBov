<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActiviteRequest;
use App\Http\Requests\FiltreActiviteRequest;
use App\Http\Resources\ActiviteResource;
use App\Models\Activite;
use App\Services\ServiceActivite;
use App\Services\ServiceAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActiviteController extends Controller
{
    public function __construct(
        private readonly ServiceActivite $activites,
        private readonly ServiceAudit $audit,
    ) {}

    public function index(FiltreActiviteRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Activite::class);

        $activites = Activite::query()
            ->with(['bovin:id,numero_boucle,nom', 'responsable:id,nom', 'campagne:id,nom', 'intrant:id,nom,unite'])
            ->withCount('partsAlimentation')
            ->filtre($request->filtres())
            ->orderBy($request->colonneDeTri(), $request->sensDuTri())
            ->orderByDesc('id')
            ->paginate($request->parPage())
            ->withQueryString();

        return ActiviteResource::collection($activites);
    }

    public function store(ActiviteRequest $request): JsonResponse
    {
        $activite = $this->activites->enregistrer($request->validated());
        $this->audit->journaliser('creation', $activite, null, $request->validated());

        return response()->json(
            new ActiviteResource($activite->load(['bovin', 'responsable', 'intrant'])->loadCount('partsAlimentation')),
            201,
        );
    }

    public function show(Activite $activite): ActiviteResource
    {
        $this->authorize('view', $activite);

        return new ActiviteResource(
            $activite->load(['bovin', 'responsable', 'campagne', 'intrant'])->loadCount('partsAlimentation'),
        );
    }

    public function update(ActiviteRequest $request, Activite $activite): ActiviteResource
    {
        $avant = $activite->only(array_keys($request->validated()));

        $this->activites->modifier($activite, $request->validated());

        $this->audit->journaliser('modification', $activite, $avant, $request->validated());

        return new ActiviteResource(
            $activite->load(['bovin', 'responsable', 'intrant'])->loadCount('partsAlimentation'),
        );
    }

    public function destroy(Activite $activite): JsonResponse
    {
        $this->authorize('delete', $activite);

        $this->audit->journaliser('suppression', $activite, $activite->toArray());

        $this->activites->supprimer($activite);

        return response()->json(null, 204);
    }
}
