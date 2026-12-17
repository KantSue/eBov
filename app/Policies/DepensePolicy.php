<?php

namespace App\Policies;

use App\Models\Depense;
use App\Models\User;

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
