<?php

namespace App\Policies;

use App\Models\Campagne;
use App\Models\User;

class CampagnePolicy extends PolicyBase
{
    private const GESTIONNAIRES = ['gerant', 'responsable_elevage'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Campagne $campagne): bool
    {
        return $this->memeExploitation($utilisateur, $campagne);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::GESTIONNAIRES);
    }

    public function update(User $utilisateur, Campagne $campagne): bool
    {
        return $campagne->estOuverte()
            && $this->autorise($utilisateur, $campagne, self::GESTIONNAIRES);
    }

    public function cloturer(User $utilisateur, Campagne $campagne): bool
    {
        return $campagne->estOuverte()
            && $this->autorise($utilisateur, $campagne, self::GESTIONNAIRES);
    }

    public function delete(User $utilisateur, Campagne $campagne): bool
    {
        return $this->autorise($utilisateur, $campagne, ['gerant'])
            && ! $campagne->productions()->exists()
            && ! $campagne->activites()->exists();
    }

    public function voirResultatsFinanciers(User $utilisateur, Campagne $campagne): bool
    {
        return $this->autorise($utilisateur, $campagne, User::ROLES_FINANCIERS);
    }
}
