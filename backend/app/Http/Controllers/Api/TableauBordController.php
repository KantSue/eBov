<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ServiceTableauBord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TableauBordController extends Controller
{
    public function __construct(private readonly ServiceTableauBord $tableauBord) {}

    public function __invoke(Request $request): JsonResponse
    {
        $exploitationId = (int) $request->user()->exploitation_id;

        return response()->json([
            'donnees' => $this->tableauBord->indicateurs($exploitationId),
        ]);
    }
}
