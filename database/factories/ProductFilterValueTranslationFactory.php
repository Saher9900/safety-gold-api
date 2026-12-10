<?php

namespace Database\Factories;

use App\Models\ProductFilterValue;
use App\Models\ProductFilterValueTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductFilterValueTranslation>
 */
class ProductFilterValueTranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_filter_value_id' => ProductFilterValue::factory(),
            'locale' => fake()->randomElement(['en', 'ar']),
            'label' => fake()->words(2, true),
        ];
    }
}
