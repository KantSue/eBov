<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalAudit;
use App\Services\ServiceIntegrite;
use App\Services\ServiceMerkle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Controle des preuves d'integrite.
 *
 * C'est la contrepartie visible du travail de cryptographie : sans un
 * endroit pour le verifier, un chainage ne prouve rien. L'acces est
 * reserve au gerant, comme la piste d'audit qu'il permet de controler.
 */
class IntegriteController extends Controller
{
    public function __construct(
        private readonly ServiceIntegrite $integrite,
        private readonly ServiceMerkle $merkle,
    ) {}

    /**
     * Etat des quatre chaines de l'exploitation.
     */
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

    /**
     * Detail d'une chaine : productions, traitements, recettes ou journal.
     */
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

    /**
     * Verifie la racine de Merkle d'une journee de traite : la signature de
     * la racine, puis la recomposition de l'arbre a partir des traites.
     */
    public function journee(Request $request, string $date): JsonResponse
    {
        $this->authorize('viewAny', JournalAudit::class);

        $request->merge(['date' => $date])->validate(['date' => ['required', 'date']]);

        return response()->json(
            $this->merkle->verifierJournee((int) $request->user()->exploitation_id, $date)
        );
    }

    /**
     * Scelle une journee a la demande. La tache nocturne le fait seule
     * chaque nuit ; cette route sert aux rattrapages, et reste rejouable
     * puisque le service remplace la racine du jour au lieu d'en ajouter.
     */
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
