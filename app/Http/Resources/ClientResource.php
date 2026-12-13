<?php

namespace App\Http\Resources;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Client
 */
class ClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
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
