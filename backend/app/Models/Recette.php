<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use App\Models\Concerns\ChaineHmac;
use App\Models\Concerns\ChiffreAttributs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recette extends Model
{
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

    public static function colonnesChiffrees(): array
    {
        return ['reference_paiement'];
    }

    public function scopeEncaissees(Builder $query): void
    {
        $query->whereIn('statut', ['emise', 'payee']);
    }

    public function estEmise(): bool
    {
        return $this->statut !== 'brouillon' && $this->statut !== 'annulee';
    }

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
