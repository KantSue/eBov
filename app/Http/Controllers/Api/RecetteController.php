<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecetteRequest;
use App\Http\Resources\RecetteResource;
use App\Models\Client;
use App\Models\Recette;
use App\Services\ServiceAudit;
use App\Services\ServiceRecette;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Ventes et bons de livraison.
 */
class RecetteController extends Controller
{
    public function __construct(
        private readonly ServiceRecette $recettes,
        private readonly ServiceAudit $audit,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Recette::class);

        $recettes = Recette::query()
            ->with('client:id,nom,type')
            ->when($request->integer('client_id'), fn ($q, $id) => $q->where('client_id', $id))
            ->when($request->string('statut')->toString(), fn ($q, $s) => $q->where('statut', $s))
            ->when($request->string('type')->toString(), fn ($q, $t) => $q->where('type', $t))
            ->when($request->date('date_debut'), fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($request->date('date_fin'), fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->latest('date')
            ->latest('id')
            ->paginate($request->integer('par_page', 25))
            ->withQueryString();

        return RecetteResource::collection($recettes);
    }

    public function store(RecetteRequest $request): JsonResponse
    {
        $client = Client::findOrFail($request->validated('client_id'));

        $recette = $this->recettes->creer($client, $request->validated());

        return (new RecetteResource($recette->load('client')))->response()->setStatusCode(201);
    }

    public function show(Recette $recette): RecetteResource
    {
        $this->authorize('view', $recette);

        return new RecetteResource($recette->load('client'));
    }

    public function update(RecetteRequest $request, Recette $recette): RecetteResource
    {
        $avant = $recette->only(array_keys($request->validated()));

        $recette->update($request->validated());

        $this->audit->journaliser('modification', $recette, $avant, $request->validated());

        return new RecetteResource($recette->load('client'));
    }

    public function destroy(Recette $recette): JsonResponse
    {
        $this->authorize('delete', $recette);

        $this->audit->journaliser('suppression', $recette, $recette->toArray());

        $recette->delete();

        return response()->json(null, 204);
    }

    /**
     * Emet et signe la recette : elle devient un bon de livraison
     * verifiable, et n'est plus modifiable.
     */
    public function emettre(Recette $recette): RecetteResource
    {
        $this->authorize('emettre', $recette);

        return new RecetteResource(
            $this->recettes->emettre($recette)->load('client'),
        );
    }

    public function encaisser(Request $request, Recette $recette): RecetteResource
    {
        $this->authorize('encaisser', $recette);

        $donnees = $request->validate([
            'mode_paiement' => ['required', Rule::in(['especes', 'mobile_money', 'virement', 'cheque'])],
            'reference_paiement' => ['nullable', 'string', 'max:100'],
        ]);

        return new RecetteResource($this->recettes->encaisser(
            $recette,
            $donnees['mode_paiement'],
            $donnees['reference_paiement'] ?? null,
        )->load('client'));
    }
}
