<?php

namespace App\Exceptions;

use App\Models\Intrant;
use Illuminate\Http\JsonResponse;
use RuntimeException;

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
