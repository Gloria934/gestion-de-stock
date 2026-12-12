<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Store;
use App\Services\StockOperationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

//tests liés à la vente
use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;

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


    //tester une vente réussie
    public function test_it_can_sell_an_article(): void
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
            'quantity' => 100,
        ]);

        $service = new StockOperationService();

        $operation = $service->sale(
            storeId: $store->id,
            articleId: $article->id,
            sellerId: $seller->id,
            quantity: 30,
            reason: 'Vente au comptoir'
        );

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 70,
        ]);

        $this->assertDatabaseHas('stock_operations', [
            'id' => $operation->id,
            'type' => StockOperationType::SALE->value,
            'seller_id' => $seller->id,
            'reason' => 'Vente au comptoir',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'operation_id' => $operation->id,
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => StockMovementType::OUT->value,
            'quantity' => 30,
            'stock_after' => 70,
        ]);
    }


    //tester Stock insuffisant
    public function test_it_rejects_a_sale_when_stock_is_insufficient(): void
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
            'quantity' => 100,
        ]);

        $service = new StockOperationService();

        try {
            $service->sale(
                storeId: $store->id,
                articleId: $article->id,
                sellerId: $seller->id,
                quantity: 120,
            );

            $this->fail('La vente aurait dû être rejetée.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'Stock insuffisant pour effectuer cette vente.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    //test pour vérifier le vendeur
    //Premier cas : Un vendeur inactif ne peut pas effectuer une vente.
    public function test_it_rejects_a_sale_by_an_inactive_seller(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $seller = Seller::factory()->create([
            'store_id' => $store->id,
            'is_active' => false,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $service = new StockOperationService();

        try {
            $service->sale(
                storeId: $store->id,
                articleId: $article->id,
                sellerId: $seller->id,
                quantity: 10,
            );

            $this->fail('La vente aurait dû être rejetée.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'Le vendeur est inexistant, inactif ou n’appartient pas à ce magasin.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    //Deuxième cas : vendeur appartenant à un autre magasin
    public function test_it_rejects_a_sale_by_a_seller_from_another_store(): void
    {
        $store = Store::factory()->create();
        $anotherStore = Store::factory()->create();

        $article = Article::factory()->create();

        $seller = Seller::factory()->create([
            'store_id' => $anotherStore->id,
            'is_active' => true,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $service = new StockOperationService();

        try {
            $service->sale(
                storeId: $store->id,
                articleId: $article->id,
                sellerId: $seller->id,
                quantity: 10,
            );

            $this->fail('La vente aurait dû être rejetée.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'Le vendeur est inexistant, inactif ou n’appartient pas à ce magasin.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    //test pour vérifier qu'une vente de quantité nulle ou négative est rejetée.

    public function test_it_rejects_invalid_sale_quantities(): void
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
            'quantity' => 100,
        ]);

        $service = new StockOperationService();

        foreach ([0, -5] as $quantity) {
            try {
                $service->sale(
                    storeId: $store->id,
                    articleId: $article->id,
                    sellerId: $seller->id,
                    quantity: $quantity,
                );

                $this->fail('La vente aurait dû être rejetée.');
            } catch (\InvalidArgumentException $exception) {
                $this->assertSame(
                    'La quantité à vendre doit être strictement positive.',
                    $exception->getMessage()
                );
            }
        }

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    //tester un transfert réussi 

    public function test_it_can_transfer_an_article_between_stores(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();

        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        Stock::factory()->create([
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 20,
        ]);

        $service = new StockOperationService();

        $operation = $service->transfer(
            sourceStoreId: $sourceStore->id,
            destinationStoreId: $destinationStore->id,
            articleId: $article->id,
            quantity: 30,
            reason: 'Réapprovisionnement du magasin',
        );

        $this->assertSame(StockOperationType::TRANSFER, $operation->type);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 70,
        ]);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $this->assertDatabaseCount('stock_operations', 1);
        $this->assertDatabaseCount('stock_movements', 2);

        $this->assertDatabaseHas('stock_movements', [
            'operation_id' => $operation->id,
            'store_id' => $sourceStore->id,
            'type' => StockMovementType::OUT->value,
            'quantity' => 30,
            'stock_after' => 70,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'operation_id' => $operation->id,
            'store_id' => $destinationStore->id,
            'type' => StockMovementType::IN->value,
            'quantity' => 30,
            'stock_after' => 50,
        ]);
    }

    //tester le stock insuffisant lors d'un transfert
    public function test_it_rejects_a_transfer_when_source_stock_is_insufficient(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();

        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 20,
        ]);

        Stock::factory()->create([
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);

        $service = new StockOperationService();

        try {
            $service->transfer(
                sourceStoreId: $sourceStore->id,
                destinationStoreId: $destinationStore->id,
                articleId: $article->id,
                quantity: 30,
            );

            $this->fail('Le transfert aurait dû être rejeté.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'Stock insuffisant dans le magasin source pour effectuer ce transfert.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 20,
        ]);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    //test pour vérifier le rejet d'un transfert vers le même magasin
    public function test_it_rejects_a_transfer_to_the_same_store(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $service = new StockOperationService();

        try {
            $service->transfer(
                sourceStoreId: $store->id,
                destinationStoreId: $store->id,
                articleId: $article->id,
                quantity: 20,
            );

            $this->fail('Le transfert aurait dû être rejeté.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'Le magasin source et le magasin destinataire doivent être différents.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    //tester les quantités invalides
    public function test_it_rejects_invalid_transfer_quantities(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();

        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $service = new StockOperationService();

        foreach ([0, -5] as $quantity) {
            try {
                $service->transfer(
                    sourceStoreId: $sourceStore->id,
                    destinationStoreId: $destinationStore->id,
                    articleId: $article->id,
                    quantity: $quantity,
                );

                $this->fail('Le transfert aurait dû être rejeté.');
            } catch (\InvalidArgumentException $exception) {
                $this->assertSame(
                    'La quantité à transférer doit être strictement positive.',
                    $exception->getMessage()
                );
            }
        }

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseCount('stock_operations', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }


    //test pour créer automatiquement le stock destinataire

    public function test_it_creates_destination_stock_when_it_does_not_exist(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();

        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        $service = new StockOperationService();

        $operation = $service->transfer(
            sourceStoreId: $sourceStore->id,
            destinationStoreId: $destinationStore->id,
            articleId: $article->id,
            quantity: 30,
        );

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 70,
        ]);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 30,
            'low_stock_threshold' => 0,
        ]);

        $this->assertDatabaseCount('stock_operations', 1);
        $this->assertDatabaseCount('stock_movements', 2);

        $this->assertSame(
            StockOperationType::TRANSFER,
            $operation->type
        );
    }


}
