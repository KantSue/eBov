<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use App\Models\Concerns\ChaineHmac;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Production extends Model
{
    use BelongsToExploitation, ChaineHmac, HasFactory;

    protected $fillable = [
        'exploitation_id',
        'campagne_id',
        'bovin_id',
        'user_id',
        'date',
        'moment',
        'litres',
        'lait_ecarte',
        'motif_ecart',
        'taux_matiere_grasse',
        'taux_proteine',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'litres' => 'decimal:2',
            'lait_ecarte' => 'boolean',
            'annulee_le' => 'datetime',
            'taux_matiere_grasse' => 'decimal:2',
            'taux_proteine' => 'decimal:2',
        ];
    }

    public function scopeCollectable(Builder $query): void
    {
        $query->where('lait_ecarte', false)->whereNull('annulee_le');
    }

    public function scopeNonAnnulees(Builder $query): void
    {
        $query->whereNull('annulee_le');
    }

    public function estAnnulee(): bool
    {
        return $this->annulee_le !== null;
    }

    public function scopeDuJour(Builder $query, string $date): void
    {
        $query->whereDate('date', $date);
    }

    public function donneesAChainer(): array
    {
        return [
            'bovin_id' => (int) $this->bovin_id,
            'campagne_id' => (int) $this->campagne_id,
            'user_id' => $this->user_id === null ? null : (int) $this->user_id,
            'date' => $this->asDateTime($this->date)->toDateString(),
            'moment' => (string) $this->moment,
            'litres' => number_format((float) $this->litres, 2, '.', ''),
            'lait_ecarte' => (bool) $this->lait_ecarte,
        ];
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }

    public function trayeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function racineMerkle(): BelongsTo
    {
        return $this->belongsTo(RacineMerkle::class);
    }
}
