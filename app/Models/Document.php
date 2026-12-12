<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    use BelongsToExploitation;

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

    /** L'objet auquel le document est rattache. */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
