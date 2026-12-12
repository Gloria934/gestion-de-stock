<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Article>
 */
class ArticleFactory extends Factory
{
    /**
     * Définit les valeurs par défaut d'un article.
     */
    public function definition(): array
    {
        return [
            'sku' => strtoupper(fake()->unique()->bothify('ART-#####')),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->numberBetween(100, 100000),
        ];
    }
}
