<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy extends PolicyBase
{
    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->aLeRole(User::ROLES_ADMINISTRATEURS);
    }

    public function view(User $utilisateur, User $cible): bool
    {
        return $utilisateur->id === $cible->id
            || ($this->memeExploitation($utilisateur, $cible)
                && $utilisateur->aLeRole(User::ROLES_ADMINISTRATEURS));
    }

    public function create(User $utilisateur): bool
    {
        return $utilisateur->estGerant();
    }

    public function update(User $utilisateur, User $cible): bool
    {
        return $this->memeExploitation($utilisateur, $cible) && $utilisateur->estGerant();
    }

    public function changerRole(User $utilisateur, User $cible): bool
    {
        return $utilisateur->id !== $cible->id && $this->update($utilisateur, $cible);
    }

    public function desactiver(User $utilisateur, User $cible): bool
    {
        return $utilisateur->id !== $cible->id && $this->update($utilisateur, $cible);
    }

    public function delete(User $utilisateur, User $cible): bool
    {
        return false;
    }
}
