<?php

namespace App\Models\Concerns;

use App\Services\Crypto\Chiffrement;
use App\Services\Crypto\ErreurCrypto;
use App\Services\Crypto\GestionCles;
use Illuminate\Database\Eloquent\Model;

/**
 * Chiffre en AES-256-GCM les colonnes declarees par colonnesChiffrees(),
 * avec la cle propre a l'exploitation.
 *
 * Le chiffrement a lieu juste avant l'ecriture, quand toutes les colonnes
 * sont connues ; le dechiffrement a lieu a la lecture de l'attribut. Le code
 * metier manipule donc des valeurs en clair sans s'en preoccuper, tandis que
 * la base ne contient que du texte illisible. Chaque exploitation ayant sa
 * propre cle, un locataire ne pourrait pas lire les colonnes d'un autre,
 * meme en contournant l'isolation applicative.
 *
 * Consequence a connaitre : une colonne chiffree ne peut plus servir dans un
 * WHERE ni dans un ORDER BY, puisque deux chiffrements d'une meme valeur
 * different (le nonce change a chaque fois). C'est le prix de la
 * confidentialite, et c'est voulu : sans cela, comparer deux chiffres
 * revelerait quelles lignes partagent la meme valeur.
 *
 * @mixin Model
 *
 * @method static void saving(\Closure|string $callback)
 */
trait ChiffreAttributs
{
    use ResoudExploitation;

    /**
     * Colonnes a proteger.
     *
     * @return list<string>
     */
    abstract public static function colonnesChiffrees(): array;

    protected static function bootChiffreAttributs(): void
    {
        static::saving(function (Model $modele): void {
            foreach (static::colonnesChiffrees() as $colonne) {
                $valeur = $modele->getAttributes()[$colonne] ?? null;

                if ($valeur === null || $valeur === '' || self::estDejaChiffre($valeur)) {
                    continue;
                }

                $modele->setAttribute($colonne, app(Chiffrement::class)->chiffrer(
                    (string) $valeur,
                    $modele->cleDeChiffrement(),
                ));
            }
        });
    }

    /**
     * @param  string  $key
     */
    public function getAttributeValue($key): mixed
    {
        $valeur = parent::getAttributeValue($key);

        if (! in_array($key, static::colonnesChiffrees(), true) || ! self::estDejaChiffre($valeur)) {
            return $valeur;
        }

        return app(Chiffrement::class)->dechiffrer($valeur, $this->cleDeChiffrement());
    }

    /**
     * Choisit la cle qui protege cette ligne.
     *
     * Le cas normal est la cle de l'exploitation : c'est elle qui garantit
     * qu'un locataire ne lira jamais les colonnes d'un autre. Reste le cas
     * des comptes de la plateforme, qui n'appartiennent a aucune
     * exploitation : ils sont proteges par la cle systeme, derivee de la
     * cle applicative, comme les lignes de journal sans exploitation.
     *
     * Cette tolerance est explicite et limitee : un modele doit la
     * reclamer en redefinissant autoriseLaCleSysteme(). Sans cela, une
     * donnee metier enregistree avant de connaitre son exploitation serait
     * chiffree avec la mauvaise cle, puis illisible une fois rattachee.
     */
    protected function cleDeChiffrement(): string
    {
        $cles = app(GestionCles::class);
        $exploitationId = $this->cleExploitationId();

        if ($exploitationId !== null) {
            return $cles->cleAes($exploitationId);
        }

        if (! $this->autoriseLaCleSysteme()) {
            throw new ErreurCrypto(
                'Operation cryptographique impossible : l\'exploitation de ce modele n\'est pas encore connue.'
            );
        }

        return $cles->cleSysteme();
    }

    /**
     * Par defaut non : une donnee metier sans exploitation est une erreur.
     */
    protected function autoriseLaCleSysteme(): bool
    {
        return false;
    }

    /**
     * Reconnait le format produit par le chiffrement :
     * « v1.<nonce>.<chiffre>.<tag> ».
     */
    protected static function estDejaChiffre(mixed $valeur): bool
    {
        return is_string($valeur)
            && str_starts_with($valeur, 'v1.')
            && substr_count($valeur, '.') === 3;
    }
}
