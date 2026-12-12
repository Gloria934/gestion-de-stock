<?php

namespace Database\Factories;

use App\Enums\StockOperationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\StockOperation>
 */
class StockOperationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => StockOperationType::SUPPLY,
            'seller_id' => null,
            'reason' => fake()->sentence(),
        ];
    }
}
