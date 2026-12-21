<?php

namespace App\Policies;

use App\Models\Intrant;
use App\Models\User;

class IntrantPolicy extends PolicyBase
{
    private const GESTIONNAIRES = ['gerant', 'responsable_elevage'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Intrant $intrant): bool
    {
        return $this->memeExploitation($utilisateur, $intrant);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::GESTIONNAIRES);
    }

    public function update(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, self::GESTIONNAIRES);
    }

    public function delete(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, ['gerant']);
    }

    public function entrer(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, self::GESTIONNAIRES);
    }

    public function consommer(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, [
            'gerant',
            'responsable_elevage',
            'trayeur',
            'veterinaire',
        ]);
    }

    public function ajuster(User $utilisateur, Intrant $intrant): bool
    {
        return $this->autorise($utilisateur, $intrant, self::GESTIONNAIRES);
    }
}
