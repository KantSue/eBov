<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Services\ServiceAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Acheteurs du lait : laiteries, collecteurs, particuliers.
 */
class ClientController extends Controller
{
    public function __construct(private readonly ServiceAudit $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Client::class);

        $recherche = $request->string('recherche')->toString();

        $clients = Client::query()
            ->withCount('recettes')
            // Le telephone est chiffre en base : il ne peut pas servir de
            // critere de recherche SQL, seul le nom est interrogeable.
            ->when($recherche !== '', fn ($q) => $q->where('nom', 'like', '%'.$recherche.'%'))
            ->when($request->string('type')->toString(), fn ($q, $type) => $q->where('type', $type))
            ->when($request->boolean('actifs_seulement'), fn ($q) => $q->where('actif', true))
            ->orderBy('nom')
            ->paginate($request->integer('par_page', 25))
            ->withQueryString();

        return ClientResource::collection($clients);
    }

    public function store(ClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());

        $this->audit->journaliser('creation', $client, null, ['nom' => $client->nom, 'type' => $client->type]);

        return (new ClientResource($client))->response()->setStatusCode(201);
    }

    public function show(Client $client): ClientResource
    {
        $this->authorize('view', $client);

        return new ClientResource($client->loadCount('recettes'));
    }

    public function update(ClientRequest $request, Client $client): ClientResource
    {
        $donnees = $request->validated();

        $client->update($donnees);

        // Le journal ne recoit que les champs non sensibles : le telephone
        // d'un acheteur n'a pas a etre recopie en clair dans l'audit.
        $this->audit->journaliser('modification', $client, null, array_diff_key($donnees, ['telephone' => null]));

        return new ClientResource($client);
    }

    /**
     * Un client qui a deja achete n'est pas supprime : ses bons de livraison
     * signes doivent rester verifiables. On le rend inactif.
     */
    public function destroy(Client $client): JsonResponse
    {
        $this->authorize('delete', $client);

        if ($client->recettes()->exists()) {
            return response()->json([
                'message' => 'Ce client a un historique de ventes. Desactivez-le plutot que de le supprimer.',
            ], 409);
        }

        $this->audit->journaliser('suppression', $client, ['nom' => $client->nom]);

        $client->delete();

        return response()->json(null, 204);
    }
}
