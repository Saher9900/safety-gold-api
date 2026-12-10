<?php

use App\Models\Product;
use App\Models\ProductSpecification;
use App\Models\ProductSpecificationTranslation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('products have ordered specifications with localized labels and values', function (): void {
    $product = Product::factory()->create();
    $material = ProductSpecification::factory()->for($product)->create([
        'sort_order' => 1,
    ]);
    $suspension = ProductSpecification::factory()->for($product)->create([
        'sort_order' => 2,
    ]);

    $materialEnglish = ProductSpecificationTranslation::factory()
        ->for($material, 'specification')
        ->create([
            'locale' => 'en',
            'label' => 'Shell material',
            'value' => 'ABS',
        ]);
    $materialArabic = ProductSpecificationTranslation::factory()
        ->for($material, 'specification')
        ->create([
            'locale' => 'ar',
            'label' => 'مادة الهيكل',
            'value' => 'ABS',
        ]);
    ProductSpecificationTranslation::factory()
        ->for($suspension, 'specification')
        ->create([
            'locale' => 'en',
            'label' => 'Suspension',
            'value' => '6-point ratchet',
        ]);

    expect($product->specifications->modelKeys())
        ->toBe([$material->id, $suspension->id])
        ->and($material->translations)->toHaveCount(2)
        ->and($materialEnglish->specification->is($material))->toBeTrue()
        ->and($materialEnglish->label)->toBe('Shell material')
        ->and($materialArabic->value)->toBe('ABS');
});

test('a specification can have only one translation per locale', function (): void {
    $specification = ProductSpecification::factory()->create();

    ProductSpecificationTranslation::factory()
        ->for($specification, 'specification')
        ->create([
            'locale' => 'en',
        ]);

    expect(fn () => ProductSpecificationTranslation::factory()
        ->for($specification, 'specification')
        ->create([
            'locale' => 'en',
        ]))
        ->toThrow(QueryException::class);
});
