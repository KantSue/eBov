<?php

namespace App\Events;

use App\Models\Production;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ProductionEnregistree
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Production $production) {}
}
