<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetLowStockThresholdRequest;
use App\Services\StockOperationService;
use Illuminate\Http\JsonResponse;

class StockThresholdController extends Controller
{
    public function __construct(
        private StockOperationService $stockOperationService
    ) {}

    public function update(SetLowStockThresholdRequest $request): JsonResponse
    {
        $stock = $this->stockOperationService->setLowStockThreshold(
            storeId: $request->integer('store_id'),
            articleId: $request->integer('article_id'),
            threshold: $request->integer('threshold'),
        );

        return response()->json([
            'message' => 'Seuil d’alerte mis à jour avec succès.',
            'data' => $stock->load(['store', 'article']),
        ]);
    }
}
