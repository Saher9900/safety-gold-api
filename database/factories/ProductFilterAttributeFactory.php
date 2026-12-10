<?php

namespace Database\Factories;

use App\Models\ProductFilterAttribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductFilterAttribute>
 */
class ProductFilterAttributeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'code' => Str::slug($name, '_'),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
