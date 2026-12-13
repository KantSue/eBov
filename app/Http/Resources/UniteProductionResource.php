<?php

namespace App\Http\Resources;

use App\Models\UniteProduction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UniteProduction
 */
class UniteProductionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'type' => $this->type,
            'capacite' => $this->capacite,
            'superficie_ha' => $this->superficie_ha === null ? null : (float) $this->superficie_ha,
            'localisation' => $this->localisation,
            'etat' => $this->etat,
            'date_creation' => $this->date_creation?->toDateString(),
            'effectif' => $this->whenCounted('bovins'),
            'places_restantes' => $this->when(
                $request->boolean('avec_occupation'),
                fn (): ?int => $this->placesRestantes(),
            ),
        ];
    }
}
