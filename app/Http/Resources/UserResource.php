<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Le telephone est dechiffre a la volee par le modele, mais il n'est
     * expose qu'a celui qui a le droit de le voir : l'interesse lui-meme ou
     * un administrateur de l'exploitation. Une ressource qui revelerait
     * toutes les colonnes annulerait le benefice du chiffrement.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $demandeur = $request->user();

        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'email' => $this->email,
            'role' => $this->role,
            'actif' => $this->actif,
            'exploitation_id' => $this->exploitation_id,
            'telephone' => $this->when(
                $demandeur !== null && ($demandeur->id === $this->id || $demandeur->aLeRole(User::ROLES_ADMINISTRATEURS)),
                fn () => $this->telephone,
            ),
            'exploitation' => new ExploitationResource($this->whenLoaded('exploitation')),
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
