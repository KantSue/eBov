<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Crypto\GestionCles;
use App\Services\ServiceRecette;
use Illuminate\Http\JsonResponse;

/**
 * Verification publique d'un bon de livraison.
 *
 * C'est la seule route de l'API accessible sans compte, et c'est tout
 * l'interet de la signature : la laiterie n'a pas besoin d'un acces a
 * l'application pour verifier un bon. Elle scanne le QR, appelle cette
 * route, et peut meme refaire le calcul elle-meme avec la cle publique.
 *
 * Deux precautions sont prises :
 *  - la reponse ne contient que ce qui figure sur le bon papier. Pas de
 *    nom de client, pas de marge, rien qui renseignerait un concurrent qui
 *    aurait ramasse un QR code ;
 *  - le jeton fait 32 caracteres aleatoires, ce qui rend inutile toute
 *    tentative de le deviner. La route est en plus limitee en debit.
 */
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
                // Distinguer les deux echecs est utile : une signature
                // invalide designe un document retouche, une chaine cassee
                // designe une base manipulee autour de lui.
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
