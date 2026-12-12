<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tache extends Model
{
    use BelongsToExploitation;

    protected $fillable = [
        'exploitation_id',
        'assignee_id',
        'createur_id',
        'titre',
        'description',
        'date_echeance',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'date_echeance' => 'date',
        ];
    }

    /** L'utilisateur charge de la tache. */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** L'utilisateur qui a cree la tache. */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'createur_id');
    }
}
