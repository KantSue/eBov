<?php

namespace App\Events;

use App\Models\Traitement;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TraitementEnregistre
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Traitement $traitement) {}
}
