<?php

namespace App\Policies;

use App\Models\Recette;
use App\Models\User;

/**
 * Ventes et bons de livraison.
 *
 * Le pivot est l'emission : tant qu'une recette est au brouillon elle se
 * corrige librement, une fois emise elle est signee et ne bouge plus. Seul
 * le statut de paiement peut encore evoluer, parce qu'il ne fait pas partie
 * du document signe.
 */
class RecettePolicy extends PolicyBase
{
    private const FINANCIERS = ['gerant', 'comptable'];

    public function viewAny(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, ['gerant', 'comptable', 'responsable_elevage']);
    }

    public function view(User $utilisateur, Recette $recette): bool
    {
        return $this->autorise($utilisateur, $recette, ['gerant', 'comptable', 'responsable_elevage']);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::FINANCIERS);
    }

    /** Un brouillon se corrige ; une recette emise est signee, donc figee. */
    public function update(User $utilisateur, Recette $recette): bool
    {
        return $recette->statut === 'brouillon'
            && $this->autorise($utilisateur, $recette, self::FINANCIERS);
    }

    public function delete(User $utilisateur, Recette $recette): bool
    {
        return $recette->statut === 'brouillon'
            && $this->autorise($utilisateur, $recette, ['gerant']);
    }

    /** Signer engage l'exploitation : le gerant et le comptable seulement. */
    public function emettre(User $utilisateur, Recette $recette): bool
    {
        return $recette->statut === 'brouillon'
            && $this->autorise($utilisateur, $recette, self::FINANCIERS);
    }

    public function encaisser(User $utilisateur, Recette $recette): bool
    {
        return $recette->statut === 'emise'
            && $this->autorise($utilisateur, $recette, self::FINANCIERS);
    }
}
