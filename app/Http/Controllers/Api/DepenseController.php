<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepenseRequest;
use App\Http\Resources\DepenseResource;
use App\Models\Depense;
use App\Services\ServiceAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Charges de l'exploitation.
 *
 * Les depenses nees d'un soin ou d'une activite apparaissent ici en lecture
 * mais ne sont pas modifiables : c'est la policy qui le refuse, pour que les
 * chiffres techniques et comptables ne divergent jamais.
 */
class DepenseController extends Controller
{
    public function __construct(private readonly ServiceAudit $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Depense::class);

        $depenses = Depense::query()
            ->with(['campagne:id,nom', 'auteur:id,nom'])
            ->when($request->string('categorie')->toString(), fn ($q, $c) => $q->where('categorie', $c))
            ->when($request->integer('campagne_id'), fn ($q, $id) => $q->where('campagne_id', $id))
            ->when($request->date('depuis'), fn ($q, $d) => $q->where('date', '>=', $d))
            ->when($request->date('jusqua'), fn ($q, $d) => $q->where('date', '<=', $d))
            ->when($request->boolean('saisies_manuelles'), fn ($q) => $q
                ->whereNull('traitement_id')
                ->whereNull('activite_id'))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($request->integer('par_page', 25))
            ->withQueryString();

        return DepenseResource::collection($depenses);
    }

    public function store(DepenseRequest $request): JsonResponse
    {
        $depense = Depense::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        $this->audit->journaliser('creation', $depense, null, $request->validated());

        return (new DepenseResource($depense->load('campagne')))->response()->setStatusCode(201);
    }

    public function show(Depense $depense): DepenseResource
    {
        $this->authorize('view', $depense);

        return new DepenseResource($depense->load(['campagne', 'auteur', 'traitement', 'activite']));
    }

    public function update(DepenseRequest $request, Depense $depense): DepenseResource
    {
        $avant = $depense->only(array_keys($request->validated()));

        $depense->update($request->validated());

        $this->audit->journaliser('modification', $depense, $avant, $request->validated());

        return new DepenseResource($depense->load('campagne'));
    }

    public function destroy(Depense $depense): JsonResponse
    {
        $this->authorize('delete', $depense);

        $this->audit->journaliser('suppression', $depense, $depense->toArray());

        $depense->delete();

        return response()->json(null, 204);
    }
}
