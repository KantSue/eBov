<?php

namespace App\Policies;

use App\Models\Activite;
use App\Models\User;

class ActivitePolicy extends PolicyBase
{
    private const HEURES_DE_CORRECTION = 24;

    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->exploitation_id !== null;
    }

    public function view(User $utilisateur, Activite $activite): bool
    {
        return $this->memeExploitation($utilisateur, $activite);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, [
            'gerant',
            'responsable_elevage',
            'trayeur',
            'veterinaire',
        ]);
    }

    public function update(User $utilisateur, Activite $activite): bool
    {
        if (! $this->memeExploitation($utilisateur, $activite)) {
            return false;
        }

        if ($this->aUnRole($utilisateur, ['gerant', 'responsable_elevage'])) {
            return true;
        }

        return $activite->user_id === $utilisateur->id
            && $activite->created_at->diffInHours(now()) < self::HEURES_DE_CORRECTION;
    }

    public function delete(User $utilisateur, Activite $activite): bool
    {
        return $this->autorise($utilisateur, $activite, ['gerant', 'responsable_elevage']);
    }
}
