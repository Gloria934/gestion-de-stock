<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockMovementIndexRequest;
use App\Services\StockQueryService;
use Illuminate\Http\JsonResponse;

class StockMovementController extends Controller
{
    public function __construct(
        private StockQueryService $stockQueryService
    ) {}

    public function index(StockMovementIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $perPage = (int) ($filters['per_page'] ?? 15);

        unset($filters['per_page'], $filters['page']);

        $movements = $this->stockQueryService->getMovements(
            filters: $filters,
            perPage: $perPage,
        );

        return response()->json([
            'message' => 'Historique des mouvements récupéré avec succès.',
            'data' => $movements,
        ]);
    }
}
