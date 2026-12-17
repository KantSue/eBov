<?php

namespace App\Policies;

use App\Models\JournalAudit;
use App\Models\User;

class JournalAuditPolicy extends PolicyBase
{
    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->estGerant();
    }

    public function view(User $utilisateur, JournalAudit $ligne): bool
    {
        return $utilisateur->estGerant() && $this->memeExploitation($utilisateur, $ligne);
    }

    public function create(User $utilisateur): bool
    {
        return false;
    }

    public function update(User $utilisateur, JournalAudit $ligne): bool
    {
        return false;
    }

    public function delete(User $utilisateur, JournalAudit $ligne): bool
    {
        return false;
    }

    public function before(User $utilisateur, string $capacite): ?bool
    {
        if (in_array($capacite, ['create', 'update', 'delete'], true)) {
            return false;
        }

        return parent::before($utilisateur, $capacite);
    }
}
