<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UniteProductionRequest;
use App\Http\Resources\UniteProductionResource;
use App\Models\UniteProduction;
use App\Services\ServiceAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Etables, paturages, nurseries et salles de traite.
 */
class UniteProductionController extends Controller
{
    public function __construct(private readonly ServiceAudit $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', UniteProduction::class);

        $unites = UniteProduction::query()
            ->withCount(['bovins', 'campagnes'])
            ->when($request->string('type')->toString(), fn ($q, $type) => $q->where('type', $type))
            ->when($request->string('etat')->toString(), fn ($q, $etat) => $q->where('etat', $etat))
            ->orderBy('code')
            ->paginate($request->integer('par_page', 25))
            ->withQueryString();

        return UniteProductionResource::collection($unites);
    }

    public function store(UniteProductionRequest $request): JsonResponse
    {
        $unite = UniteProduction::create($request->validated());

        $this->audit->journaliser('creation', $unite, null, $request->validated());

        return (new UniteProductionResource($unite))->response()->setStatusCode(201);
    }

    public function show(UniteProduction $uniteProduction): UniteProductionResource
    {
        $this->authorize('view', $uniteProduction);

        return new UniteProductionResource(
            $uniteProduction->loadCount(['bovins', 'campagnes'])
        );
    }

    public function update(UniteProductionRequest $request, UniteProduction $uniteProduction): UniteProductionResource
    {
        $avant = $uniteProduction->only(array_keys($request->validated()));

        $uniteProduction->update($request->validated());

        $this->audit->journaliser('modification', $uniteProduction, $avant, $request->validated());

        return new UniteProductionResource($uniteProduction);
    }

    /**
     * On refuse la suppression d'une unite qui porte encore des animaux ou
     * des campagnes : ses enregistrements perdraient leur rattachement.
     * Pour la retirer du service, on passe son etat a inactive.
     */
    public function destroy(UniteProduction $uniteProduction): JsonResponse
    {
        $this->authorize('delete', $uniteProduction);

        if ($uniteProduction->bovins()->exists() || $uniteProduction->campagnes()->exists()) {
            return response()->json([
                'message' => 'Cette unite porte encore des animaux ou des campagnes. Passez son etat a inactive.',
            ], 409);
        }

        $this->audit->journaliser('suppression', $uniteProduction, $uniteProduction->toArray());

        $uniteProduction->delete();

        return response()->json(null, 204);
    }
}
