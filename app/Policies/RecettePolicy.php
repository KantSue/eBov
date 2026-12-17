<?php

namespace App\Policies;

use App\Models\Recette;
use App\Models\User;

class RecettePolicy extends PolicyBase
{
    private const FINANCIERS = ['gerant', 'comptable'];

    public function viewAny(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, ['gerant', 'comptable', 'responsable_elevage']);
    }

    public function view(User $utilisateur, Recette $recette): bool
    {
        return $this->autorise($utilisateur, $recette, ['gerant', 'comptable', 'responsable_elevage']);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::FINANCIERS);
    }

    public function update(User $utilisateur, Recette $recette): bool
    {
        return $recette->statut === 'brouillon'
            && $this->autorise($utilisateur, $recette, self::FINANCIERS);
    }

    public function delete(User $utilisateur, Recette $recette): bool
    {
        return $recette->statut === 'brouillon'
            && $this->autorise($utilisateur, $recette, ['gerant']);
    }

    public function emettre(User $utilisateur, Recette $recette): bool
    {
        return $recette->statut === 'brouillon'
            && $this->autorise($utilisateur, $recette, self::FINANCIERS);
    }

    public function encaisser(User $utilisateur, Recette $recette): bool
    {
        return $recette->statut === 'emise'
            && $this->autorise($utilisateur, $recette, self::FINANCIERS);
    }
}
