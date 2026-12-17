<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Depense;
use App\Services\ServiceFinance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function __construct(private readonly ServiceFinance $finance) {}

    public function marge(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Depense::class);

        return response()->json($this->finance->marge(
            (int) $request->user()->exploitation_id,
            $request->date('depuis')?->toDateString(),
            $request->date('jusqua')?->toDateString(),
        ));
    }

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

    public function alimentation(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Depense::class);

        $request->validate([
            'depuis' => ['nullable', 'date'],
            'jusqua' => ['nullable', 'date', 'after_or_equal:depuis'],
            'campagne_id' => ['nullable', 'integer'],
        ]);

        return response()->json($this->finance->coutAlimentaireParAnimal(
            (int) $request->user()->exploitation_id,
            [
                'depuis' => $request->date('depuis')?->toDateString(),
                'jusqua' => $request->date('jusqua')?->toDateString(),
                'campagne_id' => $request->integer('campagne_id') ?: null,
            ],
        ));
    }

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
