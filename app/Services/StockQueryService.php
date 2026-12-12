<?php

namespace App\Services;

use App\Models\StockOperation;
use App\Enums\StockOperationType;
use App\Models\StockMovement;
use App\Models\Stock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

class StockQueryService
{
    /**
     * Consulte les stocks avec filtres et pagination.
     *
     * Filtres disponibles :
     * - store_id : identifiant du magasin ;
     * - article_id : identifiant de l'article ;
     * - status : low, normal ou all.
     */
    public function getStocks(
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        if ($perPage < 1) {
            throw new InvalidArgumentException(
                'Le nombre d éléments par page doit être supérieur à zéro.'
            );
        }

        // Limiter la pagination à 100 éléments maximum.
        $perPage = min($perPage, 100);

        $status = $filters['status'] ?? 'all';

        if (!in_array($status, ['low', 'normal', 'all'], true)) {
            throw new InvalidArgumentException(
                'Le statut doit être low, normal ou all.'
            );
        }

        $query = Stock::query()
            ->with(['store', 'article']);

        // Filtrer par magasin.
        $query->when(
            isset($filters['store_id']),
            fn ($query) => $query->where(
                'store_id',
                $filters['store_id']
            )
        );

        // Filtrer par article.
        $query->when(
            isset($filters['article_id']),
            fn ($query) => $query->where(
                'article_id',
                $filters['article_id']
            )
        );

        // Filtrer selon l'état du stock.
        if ($status === 'low') {
            $query->lowStock();
        } elseif ($status === 'normal') {
            $query->whereColumn(
                'quantity',
                '>=',
                'low_stock_threshold'
            );
        }

        return $query
            ->orderBy('store_id')
            ->orderBy('article_id')
            ->paginate($perPage);
    }


    /**
     * Consulte les mouvements de stock avec filtres et pagination.
     *
     * Filtres disponibles :
     * - store_id : identifiant du magasin ;
     * - article_id : identifiant de l'article ;
     * - type : in ou out ;
     * - date_from : date minimale ;
     * - date_to : date maximale.
     */
    public function getMovements(
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        if ($perPage < 1) {
            throw new InvalidArgumentException(
                "Le nombre d'éléments par page doit être supérieur à zéro."
            );
        }

        $perPage = min($perPage, 100);

        $type = $filters['type'] ?? 'all';

        if (!in_array($type, ['in', 'out', 'all'], true)) {
            throw new InvalidArgumentException(
                'Le type de mouvement doit être in, out ou all.'
            );
        }

        $query = StockMovement::query()
            ->with([
                'store',
                'article',
                'stockOperation.seller',
            ]);

        $query->when(
            isset($filters['store_id']),
            fn ($query) => $query->where(
                'store_id',
                $filters['store_id']
            )
        );

        $query->when(
            isset($filters['article_id']),
            fn ($query) => $query->where(
                'article_id',
                $filters['article_id']
            )
        );

        if ($type !== 'all') {
            $query->where('type', $type);
        }

        $query->when(
            isset($filters['date_from']),
            fn ($query) => $query->whereDate(
                'created_at',
                '>=',
                $filters['date_from']
            )
        );

        $query->when(
            isset($filters['date_to']),
            fn ($query) => $query->whereDate(
                'created_at',
                '<=',
                $filters['date_to']
            )
        );

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }



    /**
     * Consulte les opérations avec leurs mouvements associés.
     *
     * Filtres disponibles :
     * - store_id : identifiant du magasin ;
     * - article_id : identifiant de l'article ;
     * - seller_id : identifiant du vendeur ;
     * - type : supply, sale ou transfer ;
     * - date_from : date minimale ;
     * - date_to : date maximale.
     */
    public function getOperations(
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        if ($perPage < 1) {
            throw new InvalidArgumentException(
                "Le nombre d'éléments par page doit être supérieur à zéro."
            );
        }

        $perPage = min($perPage, 100);

        $type = $filters['type'] ?? 'all';

        if (!in_array(
            $type,
            ['supply', 'sale', 'transfer', 'all'],
            true
        )) {
            throw new InvalidArgumentException(
                "Le type d'opération doit être supply, sale, transfer ou all."
            );
        }

        $query = StockOperation::query()
            ->with([
                'seller',
                'stockMovements.store',
                'stockMovements.article',
            ]);

        if ($type !== 'all') {
            $query->where('type', $type);
        }

        $query->when(
            isset($filters['seller_id']),
            fn ($query) => $query->where(
                'seller_id',
                $filters['seller_id']
            )
        );

        // Filtrer les opérations qui concernent un magasin.
        if (isset($filters['store_id'])) {
            $query->whereHas(
                'stockMovements',
                fn ($movements) => $movements->where(
                    'store_id',
                    $filters['store_id']
                )
            );
        }

        // Filtrer les opérations qui concernent un article.
        if (isset($filters['article_id'])) {
            $query->whereHas(
                'stockMovements',
                fn ($movements) => $movements->where(
                    'article_id',
                    $filters['article_id']
                )
            );
        }

        $query->when(
            isset($filters['date_from']),
            fn ($query) => $query->whereDate(
                'created_at',
                '>=',
                $filters['date_from']
            )
        );

        $query->when(
            isset($filters['date_to']),
            fn ($query) => $query->whereDate(
                'created_at',
                '<=',
                $filters['date_to']
            )
        );

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }


}
