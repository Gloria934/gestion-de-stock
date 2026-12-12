<?php

namespace Tests\Feature;

use App\Services\StockOperationService;
use InvalidArgumentException;
use App\Models\Article;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockLowThresholdTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Un stock inférieur à son seuil est considéré comme faible.
     */
    public function test_it_detects_a_low_stock(): void
    {
        $stock = Stock::factory()->create([
            'quantity' => 9,
            'low_stock_threshold' => 10,
        ]);

        $this->assertTrue($stock->isLowStock());
    }

    /**
     * Un stock égal à son seuil n'est pas considéré comme faible.
     */
    public function test_stock_equal_to_threshold_is_not_low(): void
    {
        $stock = Stock::factory()->create([
            'quantity' => 10,
            'low_stock_threshold' => 10,
        ]);

        $this->assertFalse($stock->isLowStock());
    }

    /**
     * Un stock supérieur à son seuil n'est pas considéré comme faible.
     */
    public function test_stock_above_threshold_is_not_low(): void
    {
        $stock = Stock::factory()->create([
            'quantity' => 15,
            'low_stock_threshold' => 10,
        ]);

        $this->assertFalse($stock->isLowStock());
    }

    /**
     * Un seuil égal à zéro ne déclenche pas d'alerte.
     */
    public function test_zero_threshold_does_not_trigger_low_stock(): void
    {
        $stock = Stock::factory()->create([
            'quantity' => 0,
            'low_stock_threshold' => 0,
        ]);

        $this->assertFalse($stock->isLowStock());
    }

    /**
     * Le scope récupère uniquement les stocks inférieurs à leur seuil.
     */
    public function test_it_retrieves_only_low_stocks(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 9,
            'low_stock_threshold' => 10,
        ]);

        Stock::factory()->create([
            'quantity' => 10,
            'low_stock_threshold' => 10,
        ]);

        Stock::factory()->create([
            'quantity' => 15,
            'low_stock_threshold' => 10,
        ]);

        $lowStocks = Stock::lowStock()->get();

        $this->assertCount(1, $lowStocks);
        $this->assertSame(9, $lowStocks->first()->quantity);
    }


    /**
     * Définit un seuil pour un stock inexistant.
     */
    public function test_it_creates_a_stock_when_setting_its_threshold(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $service = app(StockOperationService::class);

        $stock = $service->setLowStockThreshold(
            $store->id,
            $article->id,
            10
        );

        $this->assertSame(0, $stock->quantity);
        $this->assertSame(10, $stock->low_stock_threshold);
    }

    /**
     * Modifier le seuil ne doit pas modifier la quantité disponible.
     */
    public function test_it_updates_threshold_without_changing_quantity(): void
    {
        $stock = Stock::factory()->create([
            'quantity' => 25,
            'low_stock_threshold' => 10,
        ]);

        $service = app(StockOperationService::class);

        $updatedStock = $service->setLowStockThreshold(
            $stock->store_id,
            $stock->article_id,
            15
        );

        $this->assertSame(25, $updatedStock->quantity);
        $this->assertSame(15, $updatedStock->low_stock_threshold);
    }

    /**
     * Un seuil négatif doit être refusé.
     */
    public function test_it_rejects_a_negative_threshold(): void
    {
        $stock = Stock::factory()->create();

        $service = app(StockOperationService::class);

        $this->expectException(InvalidArgumentException::class);

        $service->setLowStockThreshold(
            $stock->store_id,
            $stock->article_id,
            -1
        );
    }

    /**
     * Récupère uniquement les stocks faibles.
     */
    public function test_it_retrieves_low_stocks(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 5,
            'low_stock_threshold' => 10,
        ]);

        Stock::factory()->create([
            'quantity' => 20,
            'low_stock_threshold' => 10,
        ]);

        $service = app(StockOperationService::class);

        $lowStocks = $service->getLowStocks();

        $this->assertCount(1, $lowStocks);
        $this->assertSame(5, $lowStocks->first()->quantity);
    }

    /**
     * Filtre les stocks faibles par magasin.
     */
    public function test_it_filters_low_stocks_by_store(): void
    {
        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();
        $articleA = Article::factory()->create();
        $articleB = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $storeA->id,
            'article_id' => $articleA->id,
            'quantity' => 2,
            'low_stock_threshold' => 10,
        ]);

        Stock::factory()->create([
            'store_id' => $storeB->id,
            'article_id' => $articleB->id,
            'quantity' => 3,
            'low_stock_threshold' => 10,
        ]);

        $service = app(StockOperationService::class);

        $lowStocks = $service->getLowStocks($storeA->id);

        $this->assertCount(1, $lowStocks);
        $this->assertSame($storeA->id, $lowStocks->first()->store_id);
    }

}

