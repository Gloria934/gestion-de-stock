<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockOperationService
{
    //implémentation de la méthode de l'approvisionnement
    public function supply(
    int $storeId,
    int $articleId,
    int $quantity,
    ?string $reason = null
): StockOperation {
    if ($quantity <= 0) {
        throw new InvalidArgumentException(
            'La quantité à approvisionner doit être strictement positive.'
        );
    }

    return DB::transaction(function () use (
        $storeId,
        $articleId,
        $quantity,
        $reason
    ) {
        $stock = Stock::firstOrCreate(
            [
                'store_id' => $storeId,
                'article_id' => $articleId,
            ],
            [
                'quantity' => 0,
                'low_stock_threshold' => 0,
            ]
        );

        $stock->increment('quantity', $quantity);

        $operation = StockOperation::create([
            'type' => StockOperationType::SUPPLY,
            'reason' => $reason,
        ]);

        StockMovement::create([
            'operation_id' => $operation->id,
            'store_id' => $storeId,
            'article_id' => $articleId,
            'type' => StockMovementType::IN,
            'quantity' => $quantity,
            'stock_after' => $stock->fresh()->quantity,
        ]);

        return $operation;
    });
}

}

