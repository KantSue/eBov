<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EquipeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\ServiceAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;

/**
 * Comptes de l'exploitation.
 *
 * Un salarie n'est jamais supprime : ses traites, ses soins et ses
 * activites portent son nom et doivent rester attribuables. On le
 * desactive, ce qui lui ferme la session sans effacer son passage.
 */
class EquipeController extends Controller
{
    public function __construct(private readonly ServiceAudit $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $recherche = $request->string('recherche')->toString();

        $membres = User::query()
            ->where('exploitation_id', $request->user()->exploitation_id)
            ->when($recherche !== '', fn ($q) => $q->where(fn ($sous) => $sous
                ->where('nom', 'like', '%'.$recherche.'%')
                ->orWhere('email', 'like', '%'.$recherche.'%')))
            ->when($request->string('role')->toString(), fn ($q, $role) => $q->where('role', $role))
            ->when($request->boolean('actifs_seulement'), fn ($q) => $q->where('actif', true))
            ->orderBy('nom')
            ->paginate(min($request->integer('par_page', 25), 100))
            ->withQueryString();

        return UserResource::collection($membres);
    }

    public function store(EquipeRequest $request): JsonResponse
    {
        $donnees = $request->validated();

        $membre = User::create([
            'exploitation_id' => $request->user()->exploitation_id,
            'nom' => $donnees['nom'],
            'email' => $donnees['email'],
            'telephone' => $donnees['telephone'] ?? null,
            'password' => Hash::make($donnees['password']),
            'role' => $donnees['role'],
            'actif' => $donnees['actif'] ?? true,
        ]);

        // Le mot de passe et le telephone ne sont pas recopies dans le
        // journal : le service les expurge, on ne lui envoie que l'utile.
        $this->audit->journaliser('creation', $membre, null, [
            'nom' => $membre->nom,
            'email' => $membre->email,
            'role' => $membre->role,
        ]);

        return (new UserResource($membre))->response()->setStatusCode(201);
    }

    public function show(User $utilisateur): UserResource
    {
        $this->authorize('view', $utilisateur);

        return new UserResource($utilisateur);
    }

    /**
     * Changer un role ou desactiver un compte sont les deux actes les plus
     * sensibles de la gestion d'equipe : chacun passe par sa propre
     * capacite, qui interdit de se les appliquer a soi-meme.
     */
    public function update(EquipeRequest $request, User $utilisateur): UserResource
    {
        $donnees = $request->validated();

        if (array_key_exists('role', $donnees) && $donnees['role'] !== $utilisateur->role) {
            $this->authorize('changerRole', $utilisateur);
        }

        if (array_key_exists('actif', $donnees) && ! $donnees['actif'] && $utilisateur->actif) {
            $this->authorize('desactiver', $utilisateur);
        }

        $avant = [
            'role' => $utilisateur->role,
            'actif' => $utilisateur->actif,
        ];

        if (isset($donnees['password'])) {
            $donnees['password'] = Hash::make($donnees['password']);
        }

        $utilisateur->update($donnees);

        $this->audit->journaliser('modification', $utilisateur, $avant, [
            'role' => $utilisateur->role,
            'actif' => $utilisateur->actif,
        ]);

        return new UserResource($utilisateur->fresh());
    }
}
