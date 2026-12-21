<?php

use App\Jobs\ScellerJourneeProduction;
use App\Models\Exploitation;
use App\Services\ServiceMerkle;
use Illuminate\Support\Facades\Schedule;

$pourChaqueExploitationActive = function (callable $pourChaque): void {
    Exploitation::where('statut', 'active')
        ->pluck('id')
        ->each($pourChaque);
};
Schedule::call(function (ServiceMerkle $merkle) use ($pourChaqueExploitationActive): void {
    $date = $merkle->derniereJourneeScellable();
    $pourChaqueExploitationActive(
        fn (int $id) => ScellerJourneeProduction::dispatch($id, $date),
    );
})->dailyAt('01:00')->name('sceller-production')->withoutOverlapping();
