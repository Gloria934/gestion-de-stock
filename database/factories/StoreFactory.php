<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Store>
 */
class StoreFactory extends Factory
{
    /**
     * Définit les valeurs par défaut d'un magasin.
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('MAG-####')),
            'name' => fake()->company(),
            'address' => fake()->address(),
        ];
    }
}
