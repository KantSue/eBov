<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class PolicyBase
{
    public function before(User $utilisateur, string $capacite): ?bool
    {
        if (! $utilisateur->actif) {
            return false;
        }

        return $utilisateur->estSuperAdmin() ? true : null;
    }

    protected function memeExploitation(User $utilisateur, Model $ressource): bool
    {
        $id = $ressource->getAttribute('exploitation_id');

        return $id !== null && (int) $id === (int) $utilisateur->exploitation_id;
    }

    protected function aUnRole(User $utilisateur, array $roles): bool
    {
        return in_array($utilisateur->role, $roles, true);
    }

    protected function autorise(User $utilisateur, Model $ressource, array $roles): bool
    {
        return $this->memeExploitation($utilisateur, $ressource) && $this->aUnRole($utilisateur, $roles);
    }
}
