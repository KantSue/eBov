<?php

namespace App\Policies;

use App\Models\Production;
use App\Models\User;

class ProductionPolicy extends PolicyBase
{
    private const SAISIE = ['gerant', 'responsable_elevage', 'trayeur'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Production $production): bool
    {
        return $this->memeExploitation($utilisateur, $production);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::SAISIE);
    }

    public function update(User $utilisateur, Production $production): bool
    {
        return false;
    }

    public function delete(User $utilisateur, Production $production): bool
    {
        return false;
    }

    public function annuler(User $utilisateur, Production $production): bool
    {
        return $this->autorise($utilisateur, $production, ['gerant', 'responsable_elevage']);
    }
}
