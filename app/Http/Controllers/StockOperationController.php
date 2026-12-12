<?php

namespace App\Http\Controllers;

use App\Http\Requests\SellStockRequest;
use App\Http\Requests\SupplyStockRequest;
use App\Http\Requests\TransferStockRequest;
use App\Services\StockOperationService;
use Illuminate\Http\JsonResponse;

class StockOperationController extends Controller
{
    public function __construct(
        private StockOperationService $stockOperationService
    ) {}

    public function supply(SupplyStockRequest $request): JsonResponse
    {
        $operation = $this->stockOperationService->supply(
            storeId: $request->integer('store_id'),
            articleId: $request->integer('article_id'),
            quantity: $request->integer('quantity'),
            reason: $request->input('reason'),
        );

        return response()->json([
            'message' => 'Approvisionnement effectué avec succès.',
            'data' => $operation->load([
                'seller',
                'stockMovements.store',
                'stockMovements.article',
            ]),
        ], 201);
    }

    public function sale(SellStockRequest $request): JsonResponse
    {
        $operation = $this->stockOperationService->sale(
            storeId: $request->integer('store_id'),
            articleId: $request->integer('article_id'),
            sellerId: $request->integer('seller_id'),
            quantity: $request->integer('quantity'),
            reason: $request->input('reason'),
        );

        return response()->json([
            'message' => 'Vente effectuée avec succès.',
            'data' => $operation->load([
                'seller',
                'stockMovements.store',
                'stockMovements.article',
            ]),
        ], 201);
    }

    public function transfer(TransferStockRequest $request): JsonResponse
    {
        $operation = $this->stockOperationService->transfer(
            sourceStoreId: $request->integer('source_store_id'),
            destinationStoreId: $request->integer('destination_store_id'),
            articleId: $request->integer('article_id'),
            quantity: $request->integer('quantity'),
            reason: $request->input('reason'),
        );

        return response()->json([
            'message' => 'Transfert effectué avec succès.',
            'data' => $operation->load([
                'seller',
                'stockMovements.store',
                'stockMovements.article',
            ]),
        ], 201);
    }
}
