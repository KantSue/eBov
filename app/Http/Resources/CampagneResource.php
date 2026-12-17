<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampagneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'type_production' => $this->type_production,
            'statut' => $this->statut,
            'date_debut' => $this->date_debut?->toDateString(),
            'date_fin_prevue' => $this->date_fin_prevue?->toDateString(),
            'date_fin_reelle' => $this->date_fin_reelle?->toDateString(),
            'objectif_litres' => $this->objectif_litres === null ? null : (float) $this->objectif_litres,
            'unite_production_id' => $this->unite_production_id,
            'unite_production' => new UniteProductionResource($this->whenLoaded('uniteProduction')),
            'productions_count' => $this->whenCounted('productions'),
            'activites_count' => $this->whenCounted('activites'),

            'resultat' => $this->when(isset($this->resultat), fn () => $this->resultat),
        ];
    }
}
