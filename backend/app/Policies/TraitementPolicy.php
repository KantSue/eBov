<?php

namespace App\Policies;

use App\Models\Traitement;
use App\Models\User;

class TraitementPolicy extends PolicyBase
{
    private const SOIGNANTS = ['gerant', 'responsable_elevage', 'veterinaire'];

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Traitement $traitement): bool
    {
        return $this->memeExploitation($utilisateur, $traitement);
    }

    public function voirDiagnostic(User $utilisateur, Traitement $traitement): bool
    {
        return $this->autorise($utilisateur, $traitement, self::SOIGNANTS);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::SOIGNANTS);
    }

    public function update(User $utilisateur, Traitement $traitement): bool
    {
        return false;
    }

    public function delete(User $utilisateur, Traitement $traitement): bool
    {
        return false;
    }
}
