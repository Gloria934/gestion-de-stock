<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockIndexRequest;
use App\Services\StockQueryService;
use Illuminate\Http\JsonResponse;

class StockController extends Controller
{
    public function __construct(
        private StockQueryService $stockQueryService
    ) {}

    public function index(StockIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $perPage = (int) ($filters['per_page'] ?? 15);

        unset($filters['per_page'], $filters['page']);

        $stocks = $this->stockQueryService->getStocks(
            filters: $filters,
            perPage: $perPage,
        );

        return response()->json([
            'message' => 'Liste des stocks récupérée avec succès.',
            'data' => $stocks,
        ]);
    }
}
