<?php

namespace App\Policies;

use App\Models\Bovin;
use App\Models\User;

class BovinPolicy extends PolicyBase
{
    private const ELEVEURS = ['gerant', 'responsable_elevage'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Bovin $bovin): bool
    {
        return $this->memeExploitation($utilisateur, $bovin);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::ELEVEURS);
    }

    public function update(User $utilisateur, Bovin $bovin): bool
    {
        return $this->autorise($utilisateur, $bovin, self::ELEVEURS);
    }

    public function delete(User $utilisateur, Bovin $bovin): bool
    {
        return false;
    }
}
