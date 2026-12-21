<?php

namespace App\Models\Concerns;

use App\Services\Crypto\Chiffrement;
use App\Services\Crypto\ErreurCrypto;
use App\Services\Crypto\GestionCles;
use Illuminate\Database\Eloquent\Model;

trait ChiffreAttributs
{
    use ResoudExploitation;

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

    public function getAttributeValue($key): mixed
    {
        $valeur = parent::getAttributeValue($key);

        if (! in_array($key, static::colonnesChiffrees(), true) || ! self::estDejaChiffre($valeur)) {
            return $valeur;
        }

        return app(Chiffrement::class)->dechiffrer($valeur, $this->cleDeChiffrement());
    }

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

    protected function autoriseLaCleSysteme(): bool
    {
        return false;
    }

    protected static function estDejaChiffre(mixed $valeur): bool
    {
        return is_string($valeur)
            && str_starts_with($valeur, 'v1.')
            && substr_count($valeur, '.') === 3;
    }
}
