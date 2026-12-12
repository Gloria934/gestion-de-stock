<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Article;
use App\Models\StockOperation;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\StockMovement>
 */
class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'operation_id' => StockOperation::factory(),
            'store_id' => Store::factory(),
            'article_id' => Article::factory(),
            'type' => StockMovementType::IN->value,
            'quantity' => fake()->numberBetween(1, 100),
            'stock_after' => fake()->numberBetween(1, 500),
        ];
    }
}
