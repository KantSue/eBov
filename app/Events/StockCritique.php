<?php

namespace App\Events;

use App\Models\Intrant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StockCritique
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Intrant $intrant,
        public readonly float $quantiteRestante,
    ) {}
}
