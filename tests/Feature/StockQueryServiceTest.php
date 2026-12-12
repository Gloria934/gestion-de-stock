<?php

namespace Tests\Feature;


use App\Models\Article;
use App\Models\Stock;
use App\Models\Store;
use App\Services\StockQueryService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

use App\Models\StockOperation;
use App\Models\StockMovement;
use App\Models\Seller;
use App\Enums\StockOperationType;
use App\Enums\StockMovementType;

class StockQueryServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockQueryService $stockQueryService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stockQueryService = app(StockQueryService::class);
    }

    public function test_it_returns_paginated_stocks(): void
    {
        $store = Store::factory()->create();

        // Chaque stock doit avoir un article différent.
        $articles = Article::factory()->count(3)->create();

        foreach ($articles as $article) {
            Stock::factory()->create([
                'store_id' => $store->id,
                'article_id' => $article->id,
            ]);
        }

        $result = $this->stockQueryService->getStocks();

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertSame(3, $result->total());
        $this->assertSame(15, $result->perPage());
    }

    public function test_it_filters_stocks_by_store(): void
    {
        $store1 = Store::factory()->create();
        $store2 = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store1->id,
            'article_id' => $article->id,
        ]);

        Stock::factory()->create([
            'store_id' => $store2->id,
            'article_id' => $article->id,
        ]);

        $result = $this->stockQueryService->getStocks([
            'store_id' => $store1->id,
        ]);

        $this->assertSame(1, $result->total());
        $this->assertSame(
            $store1->id,
            $result->items()[0]->store_id
        );
    }

    public function test_it_filters_stocks_by_article(): void
    {
        $store = Store::factory()->create();
        $article1 = Article::factory()->create();
        $article2 = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article1->id,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article2->id,
        ]);

        $result = $this->stockQueryService->getStocks([
            'article_id' => $article1->id,
        ]);

        $this->assertSame(1, $result->total());
        $this->assertSame(
            $article1->id,
            $result->items()[0]->article_id
        );
    }

    public function test_it_filters_low_stocks(): void
    {
        $store = Store::factory()->create();
        $article1 = Article::factory()->create();
        $article2 = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article1->id,
            'quantity' => 5,
            'low_stock_threshold' => 10,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article2->id,
            'quantity' => 15,
            'low_stock_threshold' => 10,
        ]);

        $result = $this->stockQueryService->getStocks([
            'status' => 'low',
        ]);

        $this->assertSame(1, $result->total());
        $this->assertSame(5, $result->items()[0]->quantity);
    }

    public function test_it_filters_normal_stocks(): void
    {
        $store = Store::factory()->create();
        $article1 = Article::factory()->create();
        $article2 = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article1->id,
            'quantity' => 5,
            'low_stock_threshold' => 10,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article2->id,
            'quantity' => 10,
            'low_stock_threshold' => 10,
        ]);

        $result = $this->stockQueryService->getStocks([
            'status' => 'normal',
        ]);

        $this->assertSame(1, $result->total());
        $this->assertSame(10, $result->items()[0]->quantity);
    }

    public function test_it_rejects_an_invalid_status(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->stockQueryService->getStocks([
            'status' => 'unknown',
        ]);
    }

    public function test_it_rejects_an_invalid_per_page_value(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->stockQueryService->getStocks([], 0);
    }

    public function test_it_limits_pagination_to_100_items(): void
    {
        $result = $this->stockQueryService->getStocks([], 150);

        $this->assertSame(100, $result->perPage());
    }



    public function test_it_returns_paginated_movements(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $stock = Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
        ]);

        $operation = \App\Models\StockOperation::factory()->create();

        \App\Models\StockMovement::factory()->count(3)->create([
            'operation_id' => $operation->id,
            'store_id' => $store->id,
            'article_id' => $article->id,
        ]);

        $result = $this->stockQueryService->getMovements();

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertSame(3, $result->total());
        $this->assertSame(15, $result->perPage());
    }

    public function test_it_filters_movements_by_store_and_article(): void
    {
        $store1 = Store::factory()->create();
        $store2 = Store::factory()->create();
        $article1 = Article::factory()->create();
        $article2 = Article::factory()->create();

        $operation = \App\Models\StockOperation::factory()->create();

        \App\Models\StockMovement::factory()->create([
            'operation_id' => $operation->id,
            'store_id' => $store1->id,
            'article_id' => $article1->id,
        ]);

        \App\Models\StockMovement::factory()->create([
            'operation_id' => $operation->id,
            'store_id' => $store2->id,
            'article_id' => $article2->id,
        ]);

        $result = $this->stockQueryService->getMovements([
            'store_id' => $store1->id,
            'article_id' => $article1->id,
        ]);

        $this->assertSame(1, $result->total());
        $this->assertSame($store1->id, $result->items()[0]->store_id);
        $this->assertSame($article1->id, $result->items()[0]->article_id);
    }

    public function test_it_filters_movements_by_type(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        $operation = \App\Models\StockOperation::factory()->create();

        \App\Models\StockMovement::factory()->create([
            'operation_id' => $operation->id,
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => \App\Enums\StockMovementType::IN,
        ]);

        \App\Models\StockMovement::factory()->create([
            'operation_id' => $operation->id,
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => \App\Enums\StockMovementType::OUT,
        ]);

        $result = $this->stockQueryService->getMovements([
            'type' => 'out',
        ]);

        $this->assertSame(1, $result->total());
        $this->assertSame('out', $result->items()[0]->type->value);
    }

    public function test_it_filters_movements_by_period(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        $operation = \App\Models\StockOperation::factory()->create();

        \App\Models\StockMovement::factory()->create([
            'operation_id' => $operation->id,
            'store_id' => $store->id,
            'article_id' => $article->id,
            'created_at' => '2026-12-10 10:00:00',
        ]);

        \App\Models\StockMovement::factory()->create([
            'operation_id' => $operation->id,
            'store_id' => $store->id,
            'article_id' => $article->id,
            'created_at' => '2026-12-12 10:00:00',
        ]);

        $result = $this->stockQueryService->getMovements([
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-13',
        ]);

        $this->assertSame(1, $result->total());
    }

    public function test_it_rejects_an_invalid_movement_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->stockQueryService->getMovements([
            'type' => 'invalid',
        ]);
    }



    public function test_it_returns_paginated_operations(): void
    {
        StockOperation::factory()->count(3)->create();

        $result = $this->stockQueryService->getOperations();

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertSame(3, $result->total());
        $this->assertSame(15, $result->perPage());
    }

    public function test_it_filters_operations_by_type(): void
    {
        StockOperation::factory()->create([
            'type' => StockOperationType::SUPPLY,
        ]);

        StockOperation::factory()->create([
            'type' => StockOperationType::SALE,
        ]);

        $result = $this->stockQueryService->getOperations([
            'type' => 'sale',
        ]);

        $this->assertSame(1, $result->total());
        $this->assertSame(
            StockOperationType::SALE,
            $result->items()[0]->type
        );
    }

    public function test_it_filters_operations_by_seller(): void
    {
        $seller1 = Seller::factory()->create();
        $seller2 = Seller::factory()->create();

        StockOperation::factory()->create([
            'type' => StockOperationType::SALE,
            'seller_id' => $seller1->id,
        ]);

        StockOperation::factory()->create([
            'type' => StockOperationType::SALE,
            'seller_id' => $seller2->id,
        ]);

        $result = $this->stockQueryService->getOperations([
            'seller_id' => $seller1->id,
        ]);

        $this->assertSame(1, $result->total());
        $this->assertSame(
            $seller1->id,
            $result->items()[0]->seller_id
        );
    }

    public function test_it_returns_a_transfer_with_two_movements(): void
    {
        $store1 = Store::factory()->create();
        $store2 = Store::factory()->create();
        $article = Article::factory()->create();

        $operation = StockOperation::factory()->create([
            'type' => StockOperationType::TRANSFER,
        ]);

        StockMovement::factory()->create([
            'operation_id' => $operation->id,
            'store_id' => $store1->id,
            'article_id' => $article->id,
            'type' => StockMovementType::OUT,
            'quantity' => 5,
            'stock_after' => 10,
        ]);

        StockMovement::factory()->create([
            'operation_id' => $operation->id,
            'store_id' => $store2->id,
            'article_id' => $article->id,
            'type' => StockMovementType::IN,
            'quantity' => 5,
            'stock_after' => 15,
        ]);

        $result = $this->stockQueryService->getOperations([
            'type' => 'transfer',
        ]);

        $this->assertSame(1, $result->total());

        $transfer = $result->items()[0];

        $this->assertCount(2, $transfer->stockMovements);
        $this->assertTrue($transfer->relationLoaded('stockMovements'));
        $this->assertTrue(
            $transfer->stockMovements->contains(
                fn ($movement) => $movement->type === StockMovementType::OUT
            )
        );
        $this->assertTrue(
            $transfer->stockMovements->contains(
                fn ($movement) => $movement->type === StockMovementType::IN
            )
        );
    }

    public function test_it_filters_operations_by_period(): void
    {
        StockOperation::factory()->create([
            'created_at' => '2026-12-10 10:00:00',
        ]);

        StockOperation::factory()->create([
            'created_at' => '2026-12-12 10:00:00',
        ]);

        $result = $this->stockQueryService->getOperations([
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-13',
        ]);

        $this->assertSame(1, $result->total());
    }

    public function test_it_rejects_an_invalid_operation_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->stockQueryService->getOperations([
            'type' => 'invalid',
        ]);
    }


    public function test_it_filters_operations_by_store(): void
    {
        $store1 = Store::factory()->create();
        $store2 = Store::factory()->create();
        $article = Article::factory()->create();

        $operation1 = StockOperation::factory()->create();
        $operation2 = StockOperation::factory()->create();

        StockMovement::factory()->create([
            'operation_id' => $operation1->id,
            'store_id' => $store1->id,
            'article_id' => $article->id,
        ]);

        StockMovement::factory()->create([
            'operation_id' => $operation2->id,
            'store_id' => $store2->id,
            'article_id' => $article->id,
        ]);

        $result = $this->stockQueryService->getOperations([
            'store_id' => $store1->id,
        ]);

        $this->assertSame(1, $result->total());
    }

    public function test_it_filters_operations_by_article(): void
    {
        $store = Store::factory()->create();
        $article1 = Article::factory()->create();
        $article2 = Article::factory()->create();

        $operation1 = StockOperation::factory()->create();
        $operation2 = StockOperation::factory()->create();

        StockMovement::factory()->create([
            'operation_id' => $operation1->id,
            'store_id' => $store->id,
            'article_id' => $article1->id,
        ]);

        StockMovement::factory()->create([
            'operation_id' => $operation2->id,
            'store_id' => $store->id,
            'article_id' => $article2->id,
        ]);

        $result = $this->stockQueryService->getOperations([
            'article_id' => $article1->id,
        ]);

        $this->assertSame(1, $result->total());
    }



}
