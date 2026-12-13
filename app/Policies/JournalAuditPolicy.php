<?php

namespace App\Policies;

use App\Models\JournalAudit;
use App\Models\User;

/**
 * Piste d'audit.
 *
 * Consultable par le gerant, modifiable par personne. Un journal que son
 * lecteur peut retoucher ne prouve rien : c'est la seule table ou
 * l'interdiction d'ecrire fait partie de la fonction.
 *
 * La lecture elle-meme est restreinte : le journal contient qui a fait
 * quoi et quand, ce qui en fait aussi un outil de surveillance des
 * salaries. Le limiter au gerant evite d'en faire un objet de curiosite.
 */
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

    /**
     * Le super-admin lui-meme n'echappe pas a cette regle : le before() de
     * la classe de base l'autoriserait, on le neutralise donc ici pour les
     * capacites d'ecriture.
     */
    public function before(User $utilisateur, string $capacite): ?bool
    {
        if (in_array($capacite, ['create', 'update', 'delete'], true)) {
            return false;
        }

        return parent::before($utilisateur, $capacite);
    }
}
