<?php

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use App\Models\VariantPrice;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('variants have unique skus, stock, and currency-specific prices', function (): void {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()
        ->for($product)
        ->create([
            'sku' => 'SG-HD-104-NAVY',
            'stock_quantity' => 12,
        ]);

    $egpPrice = VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'EGP',
        'amount' => '485.00',
    ]);
    $usdPrice = VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'USD',
        'amount' => '10.25',
    ]);

    expect($variant->product->is($product))->toBeTrue()
        ->and($variant->prices)->toHaveCount(2)
        ->and($egpPrice->amount)->toBe('485.00')
        ->and($usdPrice->amount)->toBe('10.25')
        ->and($variant->stock_quantity)->toBe(12);

    expect(fn () => ProductVariant::factory()
        ->for(Product::factory())
        ->create([
            'sku' => 'SG-HD-104-NAVY',
        ]))
        ->toThrow(QueryException::class);
});

test('a variant cannot have multiple prices for the same currency', function (): void {
    $variant = ProductVariant::factory()->create();

    VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'EGP',
    ]);

    expect(fn () => VariantPrice::factory()
        ->for($variant, 'variant')
        ->create([
            'currency' => 'EGP',
        ]))
        ->toThrow(QueryException::class);
});

test('variants use admin-defined option names and values', function (): void {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->for($product)->create();
    $color = ProductOption::factory()->for($product)->create([
        'name' => 'Shell color',
    ]);
    $navy = ProductOptionValue::factory()->for($color, 'option')->create([
        'value' => 'Deep navy',
    ]);
    $size = ProductOption::factory()->for($product)->create([
        'name' => 'Helmet size',
    ]);
    $large = ProductOptionValue::factory()->for($size, 'option')->create([
        'value' => 'Large',
    ]);

    $variant->optionValues()->attach([
        $navy->id => ['product_option_id' => $color->id],
        $large->id => ['product_option_id' => $size->id],
    ]);

    $variant->load('optionValues.option');

    expect($variant->optionValues)->toHaveCount(2)
        ->and($variant->optionValues->pluck('value')->all())
        ->toContain('Deep navy', 'Large')
        ->and($variant->optionValues->firstWhere('id', $navy->id)->option->name)
        ->toBe('Shell color');
});

test('variant selections enforce one value per option and matching option values', function (): void {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->for($product)->create();
    $color = ProductOption::factory()->for($product)->create([
        'name' => 'Color',
    ]);
    $navy = ProductOptionValue::factory()->for($color, 'option')->create([
        'value' => 'Navy',
    ]);
    $yellow = ProductOptionValue::factory()->for($color, 'option')->create([
        'value' => 'Yellow',
    ]);
    $size = ProductOption::factory()->for($product)->create([
        'name' => 'Size',
    ]);
    $large = ProductOptionValue::factory()->for($size, 'option')->create([
        'value' => 'Large',
    ]);

    $variant->optionValues()->attach($navy, ['product_option_id' => $color->id]);

    expect(fn () => $variant->optionValues()->attach(
        $yellow,
        ['product_option_id' => $color->id],
    ))->toThrow(QueryException::class);

    expect(fn () => $variant->optionValues()->attach(
        $large,
        ['product_option_id' => $color->id],
    ))->toThrow(QueryException::class);
});
