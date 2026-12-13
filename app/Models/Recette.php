<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use App\Models\Concerns\ChaineHmac;
use App\Models\Concerns\ChiffreAttributs;
use Database\Factories\RecetteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Recette de l'exploitation. Une vente de lait tient lieu de bon de
 * livraison : elle porte un jeton QR public et une signature RSA.
 *
 * La laiterie scanne le QR, interroge la route publique de verification et
 * controle la signature avec la cle publique de l'exploitation. Elle sait
 * alors deux choses : le bon vient bien de cette exploitation, et pas une
 * virgule n'a bouge depuis l'emission.
 *
 * @property int $id
 * @property int $exploitation_id
 * @property int $client_id
 * @property string $type
 * @property Carbon $date
 * @property string $montant
 * @property string $statut
 * @property string|null $qr_code
 * @property string|null $signature
 */
class Recette extends Model
{
    /** @use HasFactory<RecetteFactory> */
    use BelongsToExploitation, ChaineHmac, ChiffreAttributs, HasFactory;

    protected $fillable = [
        'exploitation_id',
        'campagne_id',
        'client_id',
        'bovin_id',
        'user_id',
        'type',
        'date',
        'quantite',
        'prix_unitaire',
        'montant',
        'statut',
        'mode_paiement',
        'reference_paiement',
    ];

    protected $hidden = [
        'previous_hash',
        'hash',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantite' => 'decimal:2',
            'prix_unitaire' => 'decimal:2',
            'montant' => 'decimal:2',
        ];
    }

    /**
     * Reference de paiement : identifiant bancaire ou mobile money, donnee
     * financiere a proteger.
     *
     * @return list<string>
     */
    public static function colonnesChiffrees(): array
    {
        return ['reference_paiement'];
    }

    /**
     * @param  Builder<Recette>  $query
     */
    public function scopeEncaissees(Builder $query): void
    {
        $query->whereIn('statut', ['emise', 'payee']);
    }

    public function estEmise(): bool
    {
        return $this->statut !== 'brouillon' && $this->statut !== 'annulee';
    }

    /**
     * Ce qui est scelle, et donc ce que la signature engage.
     *
     * @return array<string, mixed>
     */
    public function donneesAChainer(): array
    {
        return [
            'client_id' => (int) $this->client_id,
            'type' => (string) $this->type,
            'date' => $this->asDateTime($this->date)->toDateString(),
            'quantite' => $this->quantite === null ? null : number_format((float) $this->quantite, 2, '.', ''),
            'prix_unitaire' => $this->prix_unitaire === null
                ? null
                : number_format((float) $this->prix_unitaire, 2, '.', ''),
            'montant' => number_format((float) $this->montant, 2, '.', ''),
        ];
    }

    /**
     * Document soumis a la signature RSA. Volontairement lisible par un
     * humain : la laiterie doit pouvoir comparer ce qu'elle verifie et ce
     * qu'elle a recu.
     */
    public function documentASigner(): string
    {
        $donnees = $this->donneesAChainer();
        $donnees['exploitation_id'] = (int) $this->exploitation_id;
        $donnees['recette_id'] = (int) $this->id;
        $donnees['qr_code'] = (string) $this->qr_code;
        ksort($donnees);

        return json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
