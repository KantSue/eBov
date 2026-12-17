<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Crypto\GestionCles;
use App\Services\ServiceRecette;
use Illuminate\Http\JsonResponse;

class VerificationPubliqueController extends Controller
{
    public function __construct(
        private readonly ServiceRecette $recettes,
        private readonly GestionCles $cles,
    ) {}

    public function __invoke(string $jeton): JsonResponse
    {
        $resultat = $this->recettes->verifierParJeton($jeton);
        $recette = $resultat['recette'];
        if ($recette === null) {
            return response()->json([
                'authentique' => false,
                'message' => 'Aucun bon de livraison ne correspond a ce code.',
            ], 404);
        }

        $authentique = $resultat['signature_valide'] && $resultat['chaine_valide'];

        return response()->json([
            'authentique' => $authentique,
            'message' => $authentique
                ? 'Bon de livraison authentique : il provient bien de cette exploitation et n\'a pas ete modifie.'
                : 'Attention : ce bon ne peut pas etre authentifie. Ne pas l\'accepter sans verification.',
            'controles' => [

                'signature' => $resultat['signature_valide'],
                'chainage' => $resultat['chaine_valide'],
            ],
            'bon' => [
                'exploitation' => $recette->exploitation->nom,
                'date' => $recette->date->toDateString(),
                'type' => $recette->type,
                'quantite' => $recette->quantite === null ? null : (float) $recette->quantite,
                'prix_unitaire' => $recette->prix_unitaire === null ? null : (float) $recette->prix_unitaire,
                'montant' => (float) $recette->montant,
            ],
            'preuve' => [
                'document_signe' => $recette->documentASigner(),
                'signature' => $recette->signature,
                'cle_publique' => $this->cles->clePubliqueSignature($recette->exploitation_id),
            ],
        ]);
    }
}
