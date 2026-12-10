<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\VariantPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VariantPrice>
 */
class VariantPriceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'currency' => 'EGP',
            'amount' => fake()->randomFloat(2, 1, 100000),
        ];
    }
}
