<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $demandeur = $request->user();

        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'type' => $this->type,
            'adresse' => $this->adresse,
            'actif' => $this->actif,
            'telephone' => $this->when(
                $demandeur !== null && $demandeur->aLeRole(User::ROLES_FINANCIERS),
                fn () => $this->telephone,
            ),
            'recettes_count' => $this->whenCounted('recettes'),
        ];
    }
}
