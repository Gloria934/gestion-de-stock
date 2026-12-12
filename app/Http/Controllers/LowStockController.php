<?php

namespace App\Http\Controllers;

use App\Services\StockOperationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LowStockController extends Controller
{
    public function __construct(
        private StockOperationService $stockOperationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $storeId = $request->query('store_id');

        $stocks = $this->stockOperationService->getLowStocks(
            storeId: $storeId !== null ? (int) $storeId : null,
        );

        return response()->json([
            'message' => 'Stocks faibles récupérés avec succès.',
            'data' => $stocks,
        ]);
    }
}
