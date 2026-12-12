<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarissement extends Model
{
    use BelongsToExploitation;

    protected $fillable = [
        'exploitation_id',
        'bovin_id',
        'date',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function bovin(): BelongsTo
    {
        return $this->belongsTo(Bovin::class);
    }
}
