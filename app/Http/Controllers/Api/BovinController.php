<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BovinRequest;
use App\Http\Resources\BovinResource;
use App\Http\Resources\ProductionResource;
use App\Http\Resources\TraitementResource;
use App\Models\Bovin;
use App\Models\User;
use App\Services\ServiceAudit;
use App\Services\ServiceFinance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BovinController extends Controller
{
    public function __construct(private readonly ServiceAudit $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Bovin::class);

        $bovins = Bovin::query()
            ->with('uniteProduction:id,code,nom')
            ->when($request->string('recherche')->toString(), fn ($q, $terme) => $q
                ->where(fn ($sous) => $sous
                    ->where('numero_boucle', 'like', "%{$terme}%")
                    ->orWhere('nom', 'like', "%{$terme}%")))
            ->when($request->string('statut')->toString(), fn ($q, $s) => $q->where('statut', $s))
            ->when($request->string('race')->toString(), fn ($q, $r) => $q->where('race', $r))
            ->when($request->integer('unite_production_id'), fn ($q, $id) => $q
                ->where('unite_production_id', $id))
            ->when($request->boolean('presents'), fn ($q) => $q->presents())
            ->when($request->boolean('en_lactation'), fn ($q) => $q->enLactation())
            ->orderBy('numero_boucle')
            ->paginate($request->integer('par_page', 25))
            ->withQueryString();

        return BovinResource::collection($bovins);
    }

    public function store(BovinRequest $request): JsonResponse
    {
        $bovin = Bovin::create($request->validated());

        $this->audit->journaliser('creation', $bovin, null, $request->validated());

        return (new BovinResource($bovin->load('uniteProduction')))->response()->setStatusCode(201);
    }

    public function show(Bovin $bovin): BovinResource
    {
        $this->authorize('view', $bovin);

        return new BovinResource($bovin->load(['uniteProduction', 'mere:id,numero_boucle,nom']));
    }

    public function update(BovinRequest $request, Bovin $bovin): BovinResource
    {
        $avant = $bovin->only(array_keys($request->validated()));

        $bovin->update($request->validated());

        $this->audit->journaliser('modification', $bovin, $avant, $request->validated());

        return new BovinResource($bovin->load('uniteProduction'));
    }

    public function dossier(Request $request, Bovin $bovin, ServiceFinance $finance): JsonResponse
    {
        $this->authorize('view', $bovin);
        $dossier = [
            'bovin' => new BovinResource($bovin->load('uniteProduction')),
            'sous_delai_attente' => $bovin->estSousDelaiAttente(),
            'productions_recentes' => ProductionResource::collection(
                $bovin->productions()->latest('date')->limit(30)->get(),
            ),
            'traitements' => TraitementResource::collection(
                $bovin->traitements()->with('intrant:id,nom,unite')->latest('date')->limit(20)->get(),
            ),
            'descendants' => BovinResource::collection(
                $bovin->descendants()->get(['id', 'numero_boucle', 'nom', 'sexe', 'date_naissance', 'statut', 'race', 'unite_production_id', 'rang_lactation']),
            ),
        ];

        if ($request->user()->aLeRole(User::ROLES_FINANCIERS)) {
            $cout = $finance->coutAlimentaireParAnimal($bovin->exploitation_id, ['bovin_id' => $bovin->id]);

            $dossier['alimentation'] = $cout['animaux'][0] ?? [
                'cout' => 0.0,
                'litres_collectables' => 0.0,
                'cout_par_litre' => null,
                'aliments' => [],
            ];
        }

        return response()->json($dossier);
    }
}
