<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('products require a category and can have an optional brand', function (): void {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();

    expect(fn () => Product::factory()->create([
        'category_id' => null,
    ]))
        ->toThrow(QueryException::class);

    $product = Product::factory()->for($category)->create();

    expect($product->category->is($category))->toBeTrue()
        ->and($product->brand_id)->toBeNull();

    $product->brand()->associate($brand);
    $product->save();
    $brand->delete();

    expect($product->fresh()->brand_id)->toBeNull();
});

test('products support localized names descriptions and slugs', function (): void {
    $product = Product::factory()->create();

    $english = ProductTranslation::factory()
        ->for($product)
        ->create([
            'locale' => 'en',
            'name' => 'Apex Safety Helmet',
            'slug' => 'apex-safety-helmet',
            'description' => 'Vented industrial helmet.',
        ]);
    $arabic = ProductTranslation::factory()
        ->for($product)
        ->create([
            'locale' => 'ar',
            'name' => 'Arabic Product Name',
            'slug' => 'apex-safety-helmet',
        ]);

    expect($product->translations)->toHaveCount(2)
        ->and($english->product->is($product))->toBeTrue()
        ->and($english->description)->toBe('Vented industrial helmet.')
        ->and($arabic->locale)->toBe('ar');
});

test('product slugs are unique within each locale', function (): void {
    ProductTranslation::factory()->create([
        'locale' => 'en',
        'slug' => 'apex-safety-helmet',
    ]);

    expect(fn () => ProductTranslation::factory()->create([
        'locale' => 'en',
        'slug' => 'apex-safety-helmet',
    ]))
        ->toThrow(QueryException::class);
});

test('products store optional country of origin and ordered localized images', function (): void {
    $product = Product::factory()->create([
        'country_of_origin' => 'Spain',
    ]);
    $variant = ProductVariant::factory()->for($product)->create();
    $productImage = ProductImage::factory()->for($product)->create([
        'storage_path' => 'products/helmet-front.webp',
        'alt_text_en' => 'Front view of the helmet',
        'alt_text_ar' => 'صورة أمامية للخوذة',
        'sort_order' => 0,
    ]);
    $variantImage = ProductImage::factory()
        ->for($product)
        ->for($variant, 'variant')
        ->create([
            'storage_path' => 'products/helmet-navy.webp',
            'sort_order' => 1,
        ]);

    expect($product->country_of_origin)->toBe('Spain')
        ->and($product->images)->toHaveCount(2)
        ->and($productImage->product->is($product))->toBeTrue()
        ->and($productImage->alt_text_en)->toBe('Front view of the helmet')
        ->and($productImage->alt_text_ar)->toBe('صورة أمامية للخوذة')
        ->and($variantImage->variant->is($variant))->toBeTrue()
        ->and($variant->images)->toHaveCount(1)
        ->and(Product::factory()->create()->country_of_origin)->toBeNull();
});
