<?php

namespace App\Models\Concerns;

use App\Services\Crypto\Chiffrement;
use App\Services\Crypto\GestionCles;
use Illuminate\Database\Eloquent\Model;

/**
 * Chaine d'integrite facon registre : chaque ligne porte l'empreinte de la
 * precedente, si bien que les enregistrements d'une exploitation forment une
 * suite ou rien ne peut etre modifie ni retire discretement.
 *
 *   hash(n) = HMAC-SHA256( cle_exploitation , donnees(n) || hash(n-1) )
 *
 * Modifier douze litres en vingt change l'empreinte de la ligne, donc celle
 * de toutes les suivantes. Supprimer une ligne casse le chainon. Et comme
 * l'empreinte est un HMAC, il faut la cle de l'exploitation pour la
 * recalculer : un attaquant qui a seulement la base ne peut pas reconstruire
 * une chaine coherente.
 *
 * Le calcul se fait a la creation uniquement : une ecriture passee est
 * definitive, ce qui est exactement la propriete recherchee.
 *
 * @mixin Model
 *
 * @property string|null $hash
 * @property string|null $previous_hash
 *
 * @method static void creating(\Closure|string $callback)
 * @method static \Illuminate\Database\Eloquent\Builder withoutGlobalScopes(array|null $scopes = null)
 */
trait ChaineHmac
{
    use ResoudExploitation;

    protected static function bootChaineHmac(): void
    {
        static::creating(function (Model $modele): void {
            $precedente = $modele->empreintePrecedente();

            $modele->previous_hash = $precedente;
            $modele->hash = $modele->calculerEmpreinte($precedente);
        });
    }

    /**
     * Colonnes qui entrent dans l'empreinte. Y mettre tout ce dont la
     * falsification doit etre detectee, et rien qui change legitimement
     * apres coup.
     *
     * @return array<string, mixed>
     */
    abstract public function donneesAChainer(): array;

    /**
     * Empreinte de cette ligne, recalculee a partir de son contenu actuel.
     */
    public function calculerEmpreinte(?string $precedente): string
    {
        $donnees = $this->donneesAChainer();
        ksort($donnees);

        $message = json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            .'|'.($precedente ?? 'origine');

        return app(Chiffrement::class)->empreinte(
            $message,
            app(GestionCles::class)->cleAes($this->cleExploitationId()),
        );
    }

    /**
     * Vrai si le contenu actuel de la ligne correspond a son empreinte.
     * C'est le controle qui revele une modification faite directement en
     * base, en contournant l'application.
     */
    public function empreinteEstCoherente(): bool
    {
        return hash_equals(
            (string) $this->hash,
            $this->calculerEmpreinte($this->previous_hash),
        );
    }

    /**
     * Derniere empreinte de la chaine de cette exploitation.
     *
     * Le verrou pessimiste est indispensable : sans lui, deux traites
     * enregistrees au meme instant liraient la meme ligne precedente et
     * produiraient deux chainons concurrents. Les services qui creent ces
     * modeles ouvrent donc toujours une transaction.
     */
    protected function empreintePrecedente(): ?string
    {
        $derniere = static::withoutGlobalScopes()
            ->where('exploitation_id', $this->cleExploitationId())
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('hash');

        return $derniere === null ? null : (string) $derniere;
    }
}
