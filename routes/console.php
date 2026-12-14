<?php

use App\Jobs\AnalyserRentabiliteBovins;
use App\Jobs\CalculerPrevisionsProduction;
use App\Jobs\DetecterAnomaliesProduction;
use App\Jobs\PrevoirRupturesStock;
use App\Jobs\ScellerJourneeProduction;
use App\Models\Exploitation;
use App\Services\ServiceMerkle;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Travaux planifies
|--------------------------------------------------------------------------
|
| Les cinq taches nocturnes de la plateforme. Chacune empile un job par
| exploitation plutot qu'un job global : une exploitation dont le traitement
| echoue n'empeche pas les autres d'aboutir, et les jobs se repartissent
| entre plusieurs workers.
|
| L'ordre compte. Le scellement passe en premier, a l'heure ou plus aucune
| traite de la veille n'arrive. Les previsions suivent, puis la detection
| d'anomalies, qui a besoin des previsions de la veille pour avoir quelque
| chose a comparer.
|
*/

/**
 * Empile un job par exploitation active.
 *
 * Une fermeture et non une fonction nommee : ce fichier est relu a chaque
 * demarrage de l'application, et les tests en demarrent une par cas. Une
 * declaration de fonction globale serait alors redeclaree, ce qui est une
 * erreur fatale en PHP.
 *
 * @var callable(callable(int): void): void
 */
$pourChaqueExploitationActive = function (callable $pourChaque): void {
    Exploitation::where('statut', 'active')
        ->pluck('id')
        ->each($pourChaque);
};

// 01 h 00 : on scelle la journee de la veille, elle est close.
Schedule::call(function (ServiceMerkle $merkle) use ($pourChaqueExploitationActive): void {
    $date = $merkle->derniereJourneeScellable();

    $pourChaqueExploitationActive(
        fn (int $id) => ScellerJourneeProduction::dispatch($id, $date),
    );
})->dailyAt('01:00')->name('sceller-production')->withoutOverlapping();

// 02 h 00 : previsions de production pour la semaine a venir.
Schedule::call(function () use ($pourChaqueExploitationActive): void {
    $pourChaqueExploitationActive(
        fn (int $id) => CalculerPrevisionsProduction::dispatch($id),
    );
})->dailyAt('02:00')->name('prevoir-production')->withoutOverlapping();

// 03 h 00 : comparaison des previsions de la veille aux traites reelles.
Schedule::call(function () use ($pourChaqueExploitationActive): void {
    $pourChaqueExploitationActive(
        fn (int $id) => DetecterAnomaliesProduction::dispatch($id),
    );
})->dailyAt('03:00')->name('detecter-anomalies')->withoutOverlapping();

// 04 h 00 : dates d'epuisement des stocks, pour commander a temps.
Schedule::call(function () use ($pourChaqueExploitationActive): void {
    $pourChaqueExploitationActive(
        fn (int $id) => PrevoirRupturesStock::dispatch($id),
    );
})->dailyAt('04:00')->name('prevoir-ruptures')->withoutOverlapping();

// 05 h 00 : classement du troupeau par rentabilite. En dernier, car il lit
// les traites et les soins du trimestre : rien ne presse, et la tache est
// la plus lourde des cinq.
Schedule::call(function () use ($pourChaqueExploitationActive): void {
    $pourChaqueExploitationActive(
        fn (int $id) => AnalyserRentabiliteBovins::dispatch($id),
    );
})->dailyAt('05:00')->name('analyser-rentabilite')->withoutOverlapping();
