<?php

namespace App\Models;

use App\Models\Concerns\ChaineHmac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Piste d'audit, elle-meme chainee : un administrateur mal intentionne ne
 * peut pas effacer la trace de son passage sans casser la chaine.
 *
 * Ce modele n'utilise volontairement pas BelongsToExploitation : les
 * actions du super-admin n'appartiennent a aucune exploitation, et le
 * journal doit rester lisible par lui en entier. L'isolation est assuree
 * par JournalAuditPolicy et par les requetes du controleur.
 *
 * @property int $id
 * @property int|null $exploitation_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $entite_type
 * @property int|null $entite_id
 */
class JournalAudit extends Model
{
    use ChaineHmac;

    protected $table = 'journal_audit';

    protected $fillable = [
        'exploitation_id',
        'user_id',
        'action',
        'entite_type',
        'entite_id',
        'anciennes_valeurs',
        'nouvelles_valeurs',
        'adresse_ip',
    ];

    protected function casts(): array
    {
        return [
            'anciennes_valeurs' => 'array',
            'nouvelles_valeurs' => 'array',
        ];
    }

    /**
     * Ce qui est scelle : qui a fait quoi, sur quoi, et depuis ou.
     *
     * Les deux colonnes JSON ne sont pas prises telles quelles. MySQL
     * reecrit le contenu d'une colonne json a l'enregistrement : il
     * reordonne les cles et ajoute une espace apres chaque deux-points. Le
     * texte relu n'est donc pas celui qui a ete envoye, et une empreinte
     * calculee sur le texte brut ne tomberait jamais juste a la relecture.
     * On les remet donc sous une forme canonique avant de les sceller.
     *
     * @return array<string, mixed>
     */
    public function donneesAChainer(): array
    {
        return [
            'user_id' => $this->user_id === null ? null : (int) $this->user_id,
            'action' => (string) $this->action,
            'entite_type' => $this->entite_type,
            'entite_id' => $this->entite_id === null ? null : (int) $this->entite_id,
            'anciennes_valeurs' => $this->canoniser($this->anciennes_valeurs),
            'nouvelles_valeurs' => $this->canoniser($this->nouvelles_valeurs),
            'adresse_ip' => $this->adresse_ip,
        ];
    }

    /**
     * Forme stable d'un contenu JSON : cles triees, a tous les niveaux.
     */
    private function canoniser(mixed $valeur): mixed
    {
        if (! is_array($valeur)) {
            return $valeur;
        }

        $trie = array_map(fn (mixed $element): mixed => $this->canoniser($element), $valeur);

        if (! array_is_list($trie)) {
            ksort($trie);
        }

        return $trie;
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }
}
