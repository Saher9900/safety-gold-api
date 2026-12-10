<?php

namespace Database\Factories;

use App\Models\ProductFilterAttribute;
use App\Models\ProductFilterValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductFilterValue>
 */
class ProductFilterValueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_filter_attribute_id' => ProductFilterAttribute::factory(),
            'value' => fake()->unique()->word(),
            'sort_order' => 0,
        ];
    }
}
