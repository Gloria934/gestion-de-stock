<?php

namespace Database\Factories;

use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Seller>
 */
class SellerFactory extends Factory
{
    /**
     * Définit les valeurs par défaut d'un vendeur.
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'is_active' => fake()->boolean(90),
        ];
    }
}
