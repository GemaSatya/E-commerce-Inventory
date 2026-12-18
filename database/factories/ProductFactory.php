<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(fake()->numberBetween(2, 4), true),
            'price' => fake()->randomFloat(2, 1000, 5000000),
            'stock_quantity' => fake()->numberBetween(0, 200),
            'category_id' => Category::factory(),
        ];
    }
}
