<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'categorie' => $this->categorie,
            'date' => $this->date?->toDateString(),
            'montant' => (float) $this->montant,
            'description' => $this->description,
            'campagne_id' => $this->campagne_id,
            'activite_id' => $this->activite_id,
            'traitement_id' => $this->traitement_id,

            'generee_automatiquement' => $this->activite_id !== null || $this->traitement_id !== null,
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
