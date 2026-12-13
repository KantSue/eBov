<?php

namespace App\Http\Resources;

use App\Models\Intrant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Intrant
 */
class IntrantResource extends JsonResource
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
            'categorie' => $this->categorie,
            'unite' => $this->unite,
            'quantite_disponible' => (float) $this->quantite_disponible,
            'seuil_alerte' => (float) $this->seuil_alerte,
            'en_alerte' => $this->estEnAlerte(),
            'delai_attente_lait_jours' => $this->delai_attente_lait_jours,
            'cout_unitaire_moyen' => $this->when(
                $demandeur !== null && $demandeur->aLeRole(User::ROLES_FINANCIERS),
                fn (): float => (float) $this->cout_unitaire_moyen,
            ),
            'valeur_stock' => $this->when(
                $demandeur !== null && $demandeur->aLeRole(User::ROLES_FINANCIERS),
                fn (): float => round((float) $this->quantite_disponible * (float) $this->cout_unitaire_moyen, 2),
            ),
        ];
    }
}
