<?php

namespace App\Policies;

use App\Models\UniteProduction;
use App\Models\User;

class UniteProductionPolicy extends PolicyBase
{
    private const GESTIONNAIRES = ['gerant', 'responsable_elevage'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, UniteProduction $unite): bool
    {
        return $this->memeExploitation($utilisateur, $unite);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::GESTIONNAIRES);
    }

    public function update(User $utilisateur, UniteProduction $unite): bool
    {
        return $this->autorise($utilisateur, $unite, self::GESTIONNAIRES);
    }

    public function delete(User $utilisateur, UniteProduction $unite): bool
    {
        return $this->autorise($utilisateur, $unite, ['gerant'])
            && ! $unite->bovins()->exists()
            && ! $unite->campagnes()->exists();
    }
}
