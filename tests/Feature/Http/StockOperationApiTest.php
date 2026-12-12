<?php

namespace Tests\Feature\Http;

use App\Models\Seller;
use App\Models\Article;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOperationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_supply_stock_through_api(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $response = $this->postJson('/api/v1/stock-operations/supply', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
            'reason' => 'Approvisionnement initial',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('message', 'Approvisionnement effectué avec succès.')
            ->assertJsonPath('data.type', 'supply')
            ->assertJsonCount(1, 'data.stock_movements');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => 'in',
            'quantity' => 50,
            'stock_after' => 50,
        ]);
    }


        public function test_it_can_sell_stock_through_api(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $seller = \App\Models\Seller::factory()->create([
            'store_id' => $store->id,
            'is_active' => true,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $response = $this->postJson('/api/v1/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 30,
            'reason' => 'Vente client',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('message', 'Vente effectuée avec succès.')
            ->assertJsonPath('data.type', 'sale')
            ->assertJsonCount(1, 'data.stock_movements');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 70,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => 'out',
            'quantity' => 30,
            'stock_after' => 70,
        ]);
    }


    public function test_it_can_transfer_stock_through_api(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $response = $this->postJson('/api/v1/stock-operations/transfer', [
            'source_store_id' => $sourceStore->id,
            'destination_store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 30,
            'reason' => 'Réapprovisionnement du magasin',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('message', 'Transfert effectué avec succès.')
            ->assertJsonPath('data.type', 'transfer')
            ->assertJsonCount(2, 'data.stock_movements');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 70,
        ]);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 30,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'type' => 'out',
            'quantity' => 30,
            'stock_after' => 70,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'type' => 'in',
            'quantity' => 30,
            'stock_after' => 30,
        ]);
    }


    public function test_it_rejects_supply_with_invalid_data(): void
    {
        $response = $this->postJson('/api/v1/stock-operations/supply', [
            'store_id' => 9999,
            'article_id' => 9999,
            'quantity' => 0,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'store_id',
                'article_id',
                'quantity',
            ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_it_rejects_sale_with_nonexistent_seller(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $response = $this->postJson('/api/v1/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => 9999,
            'quantity' => 10,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['seller_id']);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }


    public function test_it_rejects_sale_when_stock_is_insufficient(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $seller = Seller::factory()->create([
            'store_id' => $store->id,
            'is_active' => true,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);

        $response = $this->postJson('/api/v1/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 20,
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_it_rejects_sale_by_seller_from_another_store(): void
    {
        $store = Store::factory()->create();
        $otherStore = Store::factory()->create();
        $article = Article::factory()->create();

        $seller = Seller::factory()->create([
            'store_id' => $otherStore->id,
            'is_active' => true,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $response = $this->postJson('/api/v1/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 10,
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
