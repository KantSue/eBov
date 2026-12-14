<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PredictionResource;
use App\Models\Prediction;
use App\Services\ML\ClientPrevision;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Previsions produites par le service d'apprentissage.
 *
 * Rien n'est calcule ici : les previsions sont ecrites par les taches
 * nocturnes, ce controleur ne fait que les relire. L'interface reste donc
 * utilisable meme quand le service Python est arrete.
 */
class PredictionController extends Controller
{
    public function __construct(private readonly ClientPrevision $prevision) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filtres = $request->validate([
            'type' => ['nullable', Rule::in(Prediction::TYPES)],
            'anomalies_seulement' => ['nullable', 'boolean'],
            'depuis' => ['nullable', 'date'],
            'jusqua' => ['nullable', 'date'],
            'par_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $predictions = Prediction::query()
            ->with(['bovin:id,numero_boucle,nom', 'intrant:id,nom,unite'])
            ->when($filtres['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($request->boolean('anomalies_seulement'), fn ($q) => $q->alertesEnAttente())
            ->when($filtres['depuis'] ?? null, fn ($q, $d) => $q->where('date_prevue', '>=', $d))
            ->when($filtres['jusqua'] ?? null, fn ($q, $d) => $q->where('date_prevue', '<=', $d))
            // La rentabilite se lit par urgence : toutes les lignes portent
            // la meme date, les trier par date ne dirait rien.
            ->when(
                ($filtres['type'] ?? null) === 'rentabilite',
                fn ($q) => $q->orderByDesc('score'),
                fn ($q) => $q->orderBy('date_prevue'),
            )
            ->orderByDesc('id')
            ->paginate($filtres['par_page'] ?? 50)
            ->withQueryString();

        return PredictionResource::collection($predictions);
    }

    /**
     * L'isolation est assuree par le scope global du modele : une prevision
     * d'une autre exploitation n'est pas trouvee, et la route repond 404.
     */
    public function show(Prediction $prediction): PredictionResource
    {
        return new PredictionResource($prediction->load(['bovin', 'intrant']));
    }

    /**
     * Marque une alerte comme traitee : l'eleveur est alle voir l'animal.
     * L'alerte reste en base, seul son suivi change.
     */
    public function marquerTraitee(Prediction $prediction): PredictionResource
    {
        $prediction->update(['traitee' => true]);

        return new PredictionResource($prediction);
    }

    /**
     * Etat du service de prevision, pour que l'interface puisse dire
     * honnetement « previsions indisponibles » au lieu d'afficher du vide.
     */
    public function sante(): JsonResponse
    {
        return response()->json($this->prevision->sante());
    }
}
