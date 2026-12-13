<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActiviteRequest;
use App\Http\Requests\FiltreActiviteRequest;
use App\Http\Resources\ActiviteResource;
use App\Models\Activite;
use App\Services\ServiceAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

/**
 * Journal des operations techniques.
 *
 * C'est la ressource qui porte la recherche multicritere du projet :
 * recherche libre, filtres, tri et pagination, tous valides par
 * FiltreActiviteRequest.
 */
class ActiviteController extends Controller
{
    public function __construct(private readonly ServiceAudit $audit) {}

    /**
     * Liste filtree, triee et paginee.
     *
     * Les relations sont chargees d'avance : sans cela, afficher le nom de
     * l'animal et celui du responsable couterait deux requetes par ligne,
     * soit cinquante requetes pour une page de vingt-cinq.
     */
    public function index(FiltreActiviteRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Activite::class);

        $activites = Activite::query()
            ->with(['bovin:id,numero_boucle,nom', 'responsable:id,nom', 'campagne:id,nom'])
            ->filtre($request->filtres())
            ->orderBy($request->colonneDeTri(), $request->sensDuTri())
            // Depart au second critere : deux activites du meme jour
            // s'afficheraient sinon dans un ordre instable d'une page a
            // l'autre, et une ligne pourrait etre vue deux fois ou jamais.
            ->orderByDesc('id')
            ->paginate($request->parPage())
            ->withQueryString();

        return ActiviteResource::collection($activites);
    }

    public function store(ActiviteRequest $request): JsonResponse
    {
        $activite = Activite::create($request->validated() + [
            'user_id' => Auth::id(),
        ]);

        $this->audit->journaliser('creation', $activite, null, $request->validated());

        return response()->json(
            new ActiviteResource($activite->load(['bovin', 'responsable'])),
            201,
        );
    }

    public function show(Activite $activite): ActiviteResource
    {
        $this->authorize('view', $activite);

        return new ActiviteResource($activite->load(['bovin', 'responsable', 'campagne']));
    }

    public function update(ActiviteRequest $request, Activite $activite): ActiviteResource
    {
        $avant = $activite->only(array_keys($request->validated()));

        $activite->update($request->validated());

        $this->audit->journaliser('modification', $activite, $avant, $request->validated());

        return new ActiviteResource($activite->load(['bovin', 'responsable']));
    }

    public function destroy(Activite $activite): JsonResponse
    {
        $this->authorize('delete', $activite);

        $this->audit->journaliser('suppression', $activite, $activite->toArray());

        $activite->delete();

        return response()->json(null, 204);
    }
}
