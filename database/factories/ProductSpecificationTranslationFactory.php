<?php

namespace Database\Factories;

use App\Models\ProductSpecification;
use App\Models\ProductSpecificationTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductSpecificationTranslation>
 */
class ProductSpecificationTranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_specification_id' => ProductSpecification::factory(),
            'locale' => fake()->randomElement(['en', 'ar']),
            'label' => fake()->words(2, true),
            'value' => fake()->sentence(),
        ];
    }
}
