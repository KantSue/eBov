<?php

namespace App\Policies;

use App\Models\Depense;
use App\Models\User;

/**
 * Charges de l'exploitation.
 *
 * Une depense generee automatiquement par un traitement ou une activite
 * n'est pas modifiable a la main : elle reflete une operation technique
 * reelle, et la corriger ici ferait diverger les deux. On corrige
 * l'operation, la depense suit.
 */
class DepensePolicy extends PolicyBase
{
    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->aLeRole(User::ROLES_FINANCIERS);
    }

    public function view(User $utilisateur, Depense $depense): bool
    {
        return $this->autorise($utilisateur, $depense, User::ROLES_FINANCIERS);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, User::ROLES_FINANCIERS);
    }

    public function update(User $utilisateur, Depense $depense): bool
    {
        return $depense->traitement_id === null
            && $depense->activite_id === null
            && $this->autorise($utilisateur, $depense, User::ROLES_FINANCIERS);
    }

    public function delete(User $utilisateur, Depense $depense): bool
    {
        return $this->update($utilisateur, $depense) && $utilisateur->estGerant();
    }
}
