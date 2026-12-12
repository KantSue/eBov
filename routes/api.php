<?php

use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\ProduitController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/bonjour', function (Request $request) {
    return response()->json([
        'message'=>'Bonjour le monde'
    ]);
});
Route::get('/entreprise', function (Request $request) {
    return response()->json([
        'nom' => 'Ma ferme',
        'activite' => 'Production fruitière'
    ]);
});
Route::apiResource('produits', ProduitController::class);
Route::apiResource('fournisseurs', FournisseurController::class);
Route::post('/fournisseurs/{id}/produits',[FournisseurController::class,'ajouterProduit']);
