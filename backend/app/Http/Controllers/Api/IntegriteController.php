<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalAudit;
use App\Services\ServiceIntegrite;
use App\Services\ServiceMerkle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class IntegriteController extends Controller
{
    public function __construct(
        private readonly ServiceIntegrite $integrite,
        private readonly ServiceMerkle $merkle,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', JournalAudit::class);

        $rapport = $this->integrite->verifierToutesLesChaines((int) $request->user()->exploitation_id);

        return response()->json([
            'intact' => $this->integrite->toutEstIntact($rapport),
            'chaines' => $rapport,
            'verifie_le' => now()->toIso8601String(),
        ]);
    }

    public function chaine(Request $request, string $chaine): JsonResponse
    {
        $this->authorize('viewAny', JournalAudit::class);

        $modele = ServiceIntegrite::CHAINES[$chaine] ?? null;

        if ($modele === null) {
            throw ValidationException::withMessages([
                'chaine' => 'Chaine inconnue. Valeurs attendues : '.implode(', ', array_keys(ServiceIntegrite::CHAINES)).'.',
            ]);
        }

        return response()->json([
            'chaine' => $chaine,
            'rapport' => $this->integrite->verifierChaine($modele, (int) $request->user()->exploitation_id),
        ]);
    }

    public function journee(Request $request, string $date): JsonResponse
    {
        $this->authorize('viewAny', JournalAudit::class);

        $request->merge(['date' => $date])->validate(['date' => ['required', 'date']]);

        return response()->json(
            $this->merkle->verifierJournee((int) $request->user()->exploitation_id, $date)
        );
    }

    public function sceller(Request $request): JsonResponse
    {
        $this->authorize('viewAny', JournalAudit::class);

        $donnees = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:'.$this->merkle->derniereJourneeScellable()],
        ]);

        $racine = $this->merkle->scellerJournee((int) $request->user()->exploitation_id, $donnees['date']);

        return response()->json([
            'date' => $racine->date->toDateString(),
            'racine' => $racine->racine,
            'nombre_feuilles' => $racine->nombre_feuilles,
            'signature' => $racine->signature,
        ], 201);
    }
}
