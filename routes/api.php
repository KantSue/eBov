<?php

use App\Http\Controllers\Api\ActiviteController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BovinController;
use App\Http\Controllers\Api\CampagneController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DepenseController;
use App\Http\Controllers\Api\EquipeController;
use App\Http\Controllers\Api\FinanceController;
use App\Http\Controllers\Api\IntegriteController;
use App\Http\Controllers\Api\IntrantController;
use App\Http\Controllers\Api\JournalAuditController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PredictionController;
use App\Http\Controllers\Api\ProductionController;
use App\Http\Controllers\Api\RecetteController;
use App\Http\Controllers\Api\TableauBordController;
use App\Http\Controllers\Api\TraitementController;
use App\Http\Controllers\Api\UniteProductionController;
use App\Http\Controllers\Api\VerificationPubliqueController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API eBov, version 1
|--------------------------------------------------------------------------
|
| L'interface Angular est le seul client prevu : toutes les routes
| repondent en JSON et s'authentifient par jeton Sanctum.
|
| Les autorisations ne sont pas declarees ici. Chaque controleur appelle sa
| policy, ce qui evite deux definitions a tenir en phase, et garantit qu'un
| appel direct au controleur reste controle.
|
| Seules deux routes vivent hors du groupe authentifie : l'inscription et
| la verification publique d'un bon de livraison, cette derniere etant
| faite pour etre ouverte depuis le QR code par une laiterie qui n'a pas de
| compte.
|
*/

Route::prefix('v1')->group(function (): void {
    // Ouvert, mais limite : ces deux routes sont les seules a pouvoir etre
    // appelees en rafale par un inconnu.
    Route::post('/inscription', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/verifier/{jeton}', VerificationPubliqueController::class)
        ->middleware('throttle:30,1')
        ->name('api.verifier');

    Route::middleware('auth:sanctum')->group(function (): void {
        // Session
        Route::get('/moi', [AuthController::class, 'me']);
        Route::post('/deconnexion', [AuthController::class, 'logout']);

        // Vue d'ensemble
        Route::get('/tableau-bord', TableauBordController::class);

        // Structure de l'exploitation
        Route::apiResource('unites-production', UniteProductionController::class)
            ->parameters(['unites-production' => 'unite_production']);
        Route::apiResource('campagnes', CampagneController::class);
        Route::post('/campagnes/{campagne}/cloturer', [CampagneController::class, 'cloturer']);
        Route::get('/campagnes/{campagne}/resultats', [CampagneController::class, 'resultats']);

        // Troupeau
        Route::apiResource('bovins', BovinController::class)->except(['destroy']);
        Route::get('/bovins/{bovin}/dossier', [BovinController::class, 'dossier']);

        // Suivi quotidien
        Route::apiResource('activites', ActiviteController::class);

        // Traites : pas de modification ni de suppression, les lignes sont
        // scellees dans une chaine d'empreintes.
        Route::apiResource('productions', ProductionController::class)->only(['index', 'store', 'show']);
        Route::post('/productions/{production}/annuler', [ProductionController::class, 'annuler']);
        Route::get('/productions-du-jour', [ProductionController::class, 'volumeDuJour']);

        // Soins : scelles eux aussi.
        Route::apiResource('traitements', TraitementController::class)->only(['index', 'store', 'show']);

        // Stocks
        Route::apiResource('intrants', IntrantController::class);
        Route::post('/intrants/{intrant}/mouvement', [IntrantController::class, 'mouvement']);
        Route::get('/intrants/{intrant}/mouvements', [IntrantController::class, 'mouvements']);

        // Ventes
        Route::apiResource('clients', ClientController::class);
        Route::apiResource('recettes', RecetteController::class);
        Route::post('/recettes/{recette}/emettre', [RecetteController::class, 'emettre']);
        Route::post('/recettes/{recette}/encaisser', [RecetteController::class, 'encaisser']);

        // Comptabilite
        Route::apiResource('depenses', DepenseController::class);
        Route::get('/finance/marge', [FinanceController::class, 'marge']);
        Route::get('/finance/depenses', [FinanceController::class, 'depenses']);
        Route::get('/finance/campagnes', [FinanceController::class, 'classement']);

        // Previsions
        Route::get('/previsions', [PredictionController::class, 'index']);
        Route::get('/previsions/sante', [PredictionController::class, 'sante']);
        Route::get('/previsions/{prediction}', [PredictionController::class, 'show']);
        Route::post('/previsions/{prediction}/traitee', [PredictionController::class, 'marquerTraitee']);

        // Alertes
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/tout-lire', [NotificationController::class, 'toutLire']);
        Route::post('/notifications/{notification}/lire', [NotificationController::class, 'lire']);

        // Equipe
        Route::get('/equipe', [EquipeController::class, 'index']);
        Route::post('/equipe', [EquipeController::class, 'store']);
        Route::get('/equipe/{utilisateur}', [EquipeController::class, 'show']);
        Route::match(['put', 'patch'], '/equipe/{utilisateur}', [EquipeController::class, 'update']);

        // Preuves d'integrite
        Route::get('/integrite', [IntegriteController::class, 'index']);
        Route::get('/integrite/chaines/{chaine}', [IntegriteController::class, 'chaine']);
        Route::get('/integrite/journees/{date}', [IntegriteController::class, 'journee']);
        Route::post('/integrite/sceller', [IntegriteController::class, 'sceller']);

        // Audit
        Route::get('/journal-audit', [JournalAuditController::class, 'index']);
        Route::get('/journal-audit/{journalAudit}', [JournalAuditController::class, 'show']);
    });
});
