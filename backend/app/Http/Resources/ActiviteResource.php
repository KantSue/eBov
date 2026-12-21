<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActiviteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $demandeur = $request->user();

        return [
            'id' => $this->id,
            'type' => $this->type,
            'date' => $this->date?->toDateString(),
            'description' => $this->description,
            'valeur_numerique' => $this->valeur_numerique === null ? null : (float) $this->valeur_numerique,
            'intrant_id' => $this->intrant_id,
            'intrant' => $this->whenLoaded('intrant', fn (): ?array => $this->intrant === null ? null : [
                'id' => $this->intrant->id,
                'nom' => $this->intrant->nom,
                'unite' => $this->intrant->unite,
            ]),
            'quantite' => $this->quantite === null ? null : (float) $this->quantite,

            'animaux_nourris' => $this->whenCounted('partsAlimentation'),

            'cout' => $this->when(
                $demandeur !== null && $demandeur->aLeRole(User::ROLES_FINANCIERS),
                fn (): float => (float) $this->cout,
            ),
            'campagne_id' => $this->campagne_id,
            'campagne' => new CampagneResource($this->whenLoaded('campagne')),
            'bovin_id' => $this->bovin_id,
            'bovin' => new BovinResource($this->whenLoaded('bovin')),
            'user_id' => $this->user_id,
            'responsable' => new UserResource($this->whenLoaded('responsable')),
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
