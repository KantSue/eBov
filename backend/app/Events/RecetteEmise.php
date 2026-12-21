<?php

namespace App\Events;

use App\Models\Recette;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RecetteEmise
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Recette $recette) {}
}
