<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'category_id' => Category::factory(),
            'summary' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 10, 1000),
            'qty' => fake()->numberBetween(1, 100),
            'image' => null,
            'status' => fake()->randomElement(['active', 'block']),
            'is_featured' => fake()->randomElement(['yes', 'no']),
        ];
    }
}
