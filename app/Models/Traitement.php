<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Traitement extends Model
{
    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'article_id',
        'user_id',
        'date',
        'diagnostic',
        'dose',
        'delai_attente_jours',
        'fin_delai_attente',
    ];

    /** Colonnes chiffrees en AES-256-GCM avec la cle de l'exploitation. */
    public const CHIFFREES = ['diagnostic'];

    /** Enregistrement protege par une chaine d'integrite HMAC. */
    public const CHAINE_INTEGRITE = true;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'delai_attente_jours' => 'integer',
            'fin_delai_attente' => 'date',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }

    /** Le medicament administre. */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
