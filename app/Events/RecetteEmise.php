<?php

namespace App\Events;

use App\Models\Recette;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Une recette vient d'etre emise et signee : elle n'est plus modifiable.
 */
class RecetteEmise
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Recette $recette) {}
}
