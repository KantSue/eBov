<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    protected $fillable = [
        'exploitation_id',
        'documentable_type',
        'documentable_id',
        'nom',
        'type_mime',
        'chemin_fichier_chiffre',
        'empreinte_sha256',
        'taille',
    ];

    protected function casts(): array
    {
        return [
            'taille' => 'integer',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    /** L'objet auquel le document est rattache. */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
