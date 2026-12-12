<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Stock>
 */
class StockFactory extends Factory
{
    /**
     * Définit les valeurs par défaut d'une ligne de stock.
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'article_id' => Article::factory(),
            'quantity' => fake()->numberBetween(0, 500),
            'low_stock_threshold' => fake()->numberBetween(5, 30),
        ];
    }
}
