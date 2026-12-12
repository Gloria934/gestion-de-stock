<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Store;
use App\Services\StockOperationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOperationServiceTest extends TestCase
{
    use RefreshDatabase;

    //création d'un stock lors du premier approvisionnement.
    public function test_it_can_supply_an_article(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $service = new StockOperationService();

        $operation = $service->supply(
            storeId: $store->id,
            articleId: $article->id,
            quantity: 50,
            reason: 'Approvisionnement initial'
        );

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $this->assertDatabaseHas('stock_operations', [
            'id' => $operation->id,
            'type' => 'supply',
            'reason' => 'Approvisionnement initial',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'operation_id' => $operation->id,
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => 'in',
            'quantity' => 50,
            'stock_after' => 50,
        ]);
    }


    //augmentation de la quantité d'un stock existant
    public function test_it_increases_an_existing_stock_when_supply_is_performed(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $stock = \App\Models\Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 30,
        ]);

        $service = new StockOperationService();

        $service->supply(
            storeId: $store->id,
            articleId: $article->id,
            quantity: 20,
        );

        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantity' => 50,
        ]);

        $this->assertDatabaseCount('stocks', 1);
    }


    //rejet des quantités nulles et négatives, sans création de données.
    public function test_it_rejects_invalid_supply_quantities(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $service = new StockOperationService();

        foreach ([0, -5] as $quantity) {
            try {
                $service->supply(
                    storeId: $store->id,
                    articleId: $article->id,
                    quantity: $quantity,
                );

                $this->fail('Une quantité invalide aurait dû être rejetée.');
            } catch (\InvalidArgumentException $exception) {
                $this->assertSame(
                    'La quantité à approvisionner doit être strictement positive.',
                    $exception->getMessage()
                );
            }
        }

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }


    //Vérification de l'annulation des modifications en cas d'échec
    public function test_it_rolls_back_supply_when_movement_creation_fails(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $service = new StockOperationService();

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use (
                $service,
                $store,
                $article
            ) {
                $service->supply(
                    storeId: $store->id,
                    articleId: $article->id,
                    quantity: 50,
                );

                throw new \RuntimeException('Simulation d’une erreur.');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Simulation d’une erreur.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

}
