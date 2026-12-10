<?php

namespace Database\Factories;

use App\Models\ProductFilterAttribute;
use App\Models\ProductFilterAttributeTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductFilterAttributeTranslation>
 */
class ProductFilterAttributeTranslationFactory extends Factory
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
            'locale' => fake()->randomElement(['en', 'ar']),
            'label' => fake()->words(2, true),
        ];
    }
}
