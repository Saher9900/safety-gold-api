<?php

use App\Models\Product;
use App\Models\ProductFilterAttribute;
use App\Models\ProductFilterAttributeTranslation;
use App\Models\ProductFilterValue;
use App\Models\ProductFilterValueTranslation;
use App\Models\ProductOption;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('products can be assigned reusable translated filter values', function (): void {
    $attribute = ProductFilterAttribute::factory()->create([
        'code' => 'safety_standard',
    ]);
    $englishAttribute = ProductFilterAttributeTranslation::factory()
        ->for($attribute, 'attribute')
        ->create([
            'locale' => 'en',
            'label' => 'Safety standard',
        ]);
    ProductFilterAttributeTranslation::factory()
        ->for($attribute, 'attribute')
        ->create([
            'locale' => 'ar',
            'label' => 'معيار السلامة',
        ]);
    $standard = ProductFilterValue::factory()
        ->for($attribute, 'attribute')
        ->create([
            'value' => 'EN 397',
        ]);
    ProductFilterValueTranslation::factory()
        ->for($standard, 'filterValue')
        ->create([
            'locale' => 'en',
            'label' => 'EN 397 Industrial',
        ]);
    ProductFilterValueTranslation::factory()
        ->for($standard, 'filterValue')
        ->create([
            'locale' => 'ar',
            'label' => 'EN 397 صناعي',
        ]);
    $product = Product::factory()->create();

    $product->filterValues()->attach($standard);
    $product->load('filterValues.attribute.translations', 'filterValues.translations');

    expect($product->filterValues)->toHaveCount(1)
        ->and($product->filterValues->first()->value)->toBe('EN 397')
        ->and($product->filterValues->first()->attribute->code)->toBe('safety_standard')
        ->and($product->filterValues->first()->translations)->toHaveCount(2)
        ->and($englishAttribute->attribute->is($attribute))->toBeTrue()
        ->and($product->filterValues->first()->products()->count())->toBe(1);
});

test('filter attributes and values have unique stable identifiers', function (): void {
    $attribute = ProductFilterAttribute::factory()->create([
        'code' => 'safety_standard',
    ]);
    ProductFilterValue::factory()->for($attribute, 'attribute')->create([
        'value' => 'EN 397',
    ]);

    expect(fn () => ProductFilterAttribute::factory()->create([
        'code' => 'safety_standard',
    ]))->toThrow(QueryException::class);

    expect(fn () => ProductFilterValue::factory()
        ->for($attribute, 'attribute')
        ->create([
            'value' => 'EN 397',
        ]))->toThrow(QueryException::class);
});

test('variant option definitions can opt into product filtering', function (): void {
    $option = ProductOption::factory()->create([
        'name' => 'Size',
        'is_filterable' => true,
    ]);

    expect($option->is_filterable)->toBeTrue()
        ->and(ProductOption::factory()->create()->is_filterable)->toBeFalse();
});
