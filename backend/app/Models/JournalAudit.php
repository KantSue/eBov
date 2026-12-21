<?php

namespace App\Models;

use App\Models\Concerns\ChaineHmac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
