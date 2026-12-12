<?php

namespace App\Exceptions;

use App\Models\Intrant;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Levee quand une sortie de stock rendrait la quantite disponible negative.
 *
 * C'est la contrainte metier « jamais de stock negatif ». L'exception est
 * levee a l'interieur de la transaction : tout ce qui avait deja ete ecrit
 * (mouvement, activite, traitement) est annule d'un bloc.
 */
class StockInsuffisant extends RuntimeException
{
    public function __construct(
        public readonly Intrant $intrant,
        public readonly float $demandee,
        public readonly float $disponible,
    ) {
        parent::__construct(sprintf(
            'Stock insuffisant pour « %s » : %.2f %s demandes, %.2f disponibles.',
            $intrant->nom,
            $demandee,
            $intrant->unite,
            $disponible,
        ));
    }

    /**
     * 409 Conflict plutot que 422 : la demande est valide en elle-meme,
     * c'est l'etat du stock au moment de l'appel qui l'empeche. Un client
     * qui recoit ce code sait qu'il peut reessayer apres reapprovisionnement.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'erreur' => 'stock_insuffisant',
            'intrant' => [
                'id' => $this->intrant->id,
                'nom' => $this->intrant->nom,
                'unite' => $this->intrant->unite,
                'disponible' => $this->disponible,
                'demandee' => $this->demandee,
            ],
        ], 409);
    }
}
