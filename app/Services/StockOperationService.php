<?php

namespace App\Services;

use App\Models\Article;
use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;


class StockOperationService
{
    //implémentation de la méthode de l'approvisionnement
    public function supply
    (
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
        }, attempts: 5);
    }

    //implémentation de la méthode de vente
    public function sale(
        int $storeId,
        int $articleId,
        int $sellerId,
        int $quantity,
        ?string $reason = null
    ): StockOperation {
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'La quantité à vendre doit être strictement positive.'
            );
        }

        return DB::transaction(function () use (
            $storeId,
            $articleId,
            $sellerId,
            $quantity,
            $reason
        ) {
            $seller = Seller::query()
                ->where('id', $sellerId)
                ->where('store_id', $storeId)
                ->where('is_active', true)
                ->first();

            if (!$seller) {
                throw new InvalidArgumentException(
                    'Le vendeur est inexistant, inactif ou n’appartient pas à ce magasin.'
                );
            }

            $stock = Stock::query()
                ->where('store_id', $storeId)
                ->where('article_id', $articleId)
                ->first();

            if (!$stock) {
                throw new InvalidArgumentException(
                    'Aucun stock trouvé pour cet article dans ce magasin.'
                );
            }

            $updated = Stock::query()
                ->where('id', $stock->id)
                ->where('quantity', '>=', $quantity)
                ->decrement('quantity', $quantity);

            if ($updated !== 1) {
                throw new InvalidArgumentException(
                    'Stock insuffisant pour effectuer cette vente.'
                );
            }

            $stockAfter = $stock->fresh()->quantity;

            $operation = StockOperation::create([
                'type' => StockOperationType::SALE,
                'seller_id' => $seller->id,
                'reason' => $reason,
            ]);

            StockMovement::create([
                'operation_id' => $operation->id,
                'store_id' => $storeId,
                'article_id' => $articleId,
                'type' => StockMovementType::OUT,
                'quantity' => $quantity,
                'stock_after' => $stockAfter,
            ]);

            return $operation;
        }, attempts: 5);
    }

    // Implémentation de la méthode de transfert
    public function transfer(
        int $sourceStoreId,
        int $destinationStoreId,
        int $articleId,
        int $quantity,
        ?string $reason = null
    ): StockOperation {
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'La quantité à transférer doit être strictement positive.'
            );
        }

        if ($sourceStoreId === $destinationStoreId) {
            throw new InvalidArgumentException(
                'Le magasin source et le magasin destinataire doivent être différents.'
            );
        }

        return DB::transaction(function () use (
            $sourceStoreId,
            $destinationStoreId,
            $articleId,
            $quantity,
            $reason
        ) {
            $sourceStock = Stock::query()
                ->where('store_id', $sourceStoreId)
                ->where('article_id', $articleId)
                ->first();

            if (!$sourceStock) {
                throw new InvalidArgumentException(
                    'Aucun stock trouvé pour cet article dans le magasin source.'
                );
            }

             $updated = Stock::query()
                ->where('id', $sourceStock->id)
                ->where('quantity', '>=', $quantity)
                ->decrement('quantity', $quantity);

            if ($updated !== 1) {
                throw new InvalidArgumentException(
                    'Stock insuffisant dans le magasin source pour effectuer ce transfert.'
                );
            }

             $sourceStockAfter = $sourceStock->fresh()->quantity;

            $destinationStock = Stock::firstOrCreate(
                [
                    'store_id' => $destinationStoreId,
                    'article_id' => $articleId,
                ],
                [
                    'quantity' => 0,
                    'low_stock_threshold' => 0,
                ]
            
            );

            $destinationStock->increment('quantity', $quantity);

            $destinationStockAfter = $destinationStock->fresh()->quantity;

            $operation = StockOperation::create([
                'type' => StockOperationType::TRANSFER,
                'reason' => $reason,
            ]);

            StockMovement::create([
                'operation_id' => $operation->id,
                'store_id' => $sourceStoreId,
                'article_id' => $articleId,
                'type' => StockMovementType::OUT,
                'quantity' => $quantity,
                'stock_after' => $sourceStockAfter,
            ]);

            StockMovement::create([
                'operation_id' => $operation->id,
                'store_id' => $destinationStoreId,
                'article_id' => $articleId,
                'type' => StockMovementType::IN,
                'quantity' => $quantity,
                'stock_after' => $destinationStockAfter,
            ]);

            return $operation;
        }, attempts: 5);

    }


    /**
     * Définit ou modifie le seuil d'alerte d'un article dans un magasin.
     */
    public function setLowStockThreshold(
        int $storeId,
        int $articleId,
        int $threshold
    ): Stock {
        if ($threshold < 0) {
            throw new InvalidArgumentException(
                'Le seuil de stock faible doit être positif ou nul.'
            );
        }

        return DB::transaction(function () use (
            $storeId,
            $articleId,
            $threshold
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

            $stock->update([
                'low_stock_threshold' => $threshold,
            ]);

            return $stock->fresh();
        }, attempts: 5);
    }



    /**
     * Récupère les stocks inférieurs à leur seuil d'alerte.
     *
     * Si un identifiant de magasin est fourni,
     * seuls les stocks de ce magasin sont retournés.
     */
    public function getLowStocks(?int $storeId = null)
    {
        return Stock::query()
            ->with(['store', 'article'])
            ->lowStock()
            ->when(
                $storeId !== null,
                fn ($query) => $query->where('store_id', $storeId)
            )
            ->orderBy('store_id')
            ->orderBy('article_id')
            ->get();
    }


}

