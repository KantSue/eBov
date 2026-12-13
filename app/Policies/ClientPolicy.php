<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

/**
 * Acheteurs du lait et des animaux.
 *
 * Un client lie a des recettes n'est pas supprimable : ses ventes passees
 * doivent rester rattachees a quelqu'un. On le desactive, ce qui le retire
 * des listes sans toucher a l'historique.
 */
class ClientPolicy extends PolicyBase
{
    private const COMMERCIAUX = ['gerant', 'comptable'];

    public function viewAny(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, ['gerant', 'comptable', 'responsable_elevage']);
    }

    public function view(User $utilisateur, Client $client): bool
    {
        return $this->autorise($utilisateur, $client, ['gerant', 'comptable', 'responsable_elevage']);
    }

    public function create(User $utilisateur): bool
    {
        return $this->aUnRole($utilisateur, self::COMMERCIAUX);
    }

    public function update(User $utilisateur, Client $client): bool
    {
        return $this->autorise($utilisateur, $client, self::COMMERCIAUX);
    }

    public function delete(User $utilisateur, Client $client): bool
    {
        return $this->autorise($utilisateur, $client, ['gerant'])
            && ! $client->recettes()->exists();
    }
}
