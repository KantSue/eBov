<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ML\ClientPrevision;
use App\Services\ServiceTableauBord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tableau de bord de l'exploitation.
 */
class TableauBordController extends Controller
{
    public function __construct(
        private readonly ServiceTableauBord $tableauBord,
        private readonly ClientPrevision $prevision,
    ) {}

    /**
     * Indicateurs de gestion, servis depuis le cache.
     *
     * L'etat du service de prevision est renvoye avec les chiffres : si le
     * modele est eteint, l'interface doit le dire plutot que d'afficher un
     * espace vide qu'on prendrait pour une absence d'anomalie.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $exploitationId = (int) $request->user()->exploitation_id;

        return response()->json([
            'donnees' => $this->tableauBord->indicateurs($exploitationId),
            'service_prevision' => $this->prevision->sante(),
        ]);
    }
}
