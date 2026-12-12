<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneRation extends Model
{
    protected $table = 'lignes_ration';

    protected $fillable = [
        'exploitation_id',
        'ration_id',
        'article_id',
        'quantite_par_jour',
    ];

    protected function casts(): array
    {
        return [
            'quantite_par_jour' => 'decimal:2',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function ration(): BelongsTo
    {
        return $this->belongsTo(Ration::class);
    }

    /** L'aliment distribue. */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
