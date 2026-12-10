<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'product_variant_id' => null,
            'storage_path' => 'products/'.fake()->uuid().'.webp',
            'alt_text_en' => fake()->optional()->sentence(3),
            'alt_text_ar' => fake()->optional()->sentence(3),
            'sort_order' => 0,
        ];
    }
}
