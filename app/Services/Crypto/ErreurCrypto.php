<?php

namespace App\Services\Crypto;

use RuntimeException;

/**
 * Echec d'une operation cryptographique : cle illisible, tag GCM invalide,
 * service Python injoignable, signature impossible a produire.
 *
 * Volontairement avare en details dans son message : une erreur trop
 * bavarde renseigne un attaquant sur la raison de l'echec.
 */
class ErreurCrypto extends RuntimeException
{
    public static function dechiffrementImpossible(): self
    {
        return new self('Dechiffrement impossible : donnee alteree ou cle incorrecte.');
    }

    public static function formatInvalide(): self
    {
        return new self('Format de message chiffre invalide.');
    }

    public static function cleIntrouvable(string $chemin): self
    {
        return new self("Cle cryptographique introuvable : {$chemin}");
    }

    public static function serviceIndisponible(string $raison): self
    {
        return new self("Service de cryptographie indisponible : {$raison}");
    }

    public static function algorithmeInconnu(string $algorithme): self
    {
        return new self("Algorithme de signature inconnu : {$algorithme}");
    }
}
