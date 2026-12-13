<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Depense;
use App\Services\ServiceFinance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Synthese economique de l'exploitation.
 *
 * Toutes les routes exigent un role financier : la policy des depenses sert
 * de reference, puisque c'est elle qui decide qui a le droit de voir
 * l'argent de l'exploitation.
 */
class FinanceController extends Controller
{
    public function __construct(private readonly ServiceFinance $finance) {}

    /**
     * Recettes, charges et marge sur une periode.
     */
    public function marge(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Depense::class);

        return response()->json($this->finance->marge(
            (int) $request->user()->exploitation_id,
            $request->date('depuis')?->toDateString(),
            $request->date('jusqua')?->toDateString(),
        ));
    }

    /**
     * Repartition des charges par categorie : ou part l'argent.
     */
    public function depenses(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Depense::class);

        return response()->json([
            'categories' => $this->finance->depensesParCategorie(
                (int) $request->user()->exploitation_id,
                $request->date('depuis')?->toDateString(),
                $request->date('jusqua')?->toDateString(),
            ),
        ]);
    }

    /**
     * Campagnes classees par marge : lesquelles ont rapporte.
     */
    public function classement(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Depense::class);

        return response()->json([
            'campagnes' => $this->finance->classementCampagnes(
                (int) $request->user()->exploitation_id,
                min($request->integer('limite', 5), 20),
            ),
        ]);
    }
}
