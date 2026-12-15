<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\ProductionDemoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('production demo catalog seeder imports the complete catalog idempotently without creating accounts', function (): void {
    Storage::fake(config('filesystems.default'));

    $seeder = app(ProductionDemoCatalogSeeder::class);
    $seeder->run();
    $seeder->run();

    expect(Category::query()->count())->toBe(8)
        ->and(Brand::query()->count())->toBe(3)
        ->and(Product::query()->count())->toBe(28)
        ->and(ProductVariant::query()->count())->toBe(28)
        ->and(ProductImage::query()->count())->toBe(28)
        ->and(User::query()->count())->toBe(0);

    $chemicalGloves = Category::query()
        ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', 'chemical-gloves'))
        ->firstOrFail();
    expect($chemicalGloves->parent_id)->toBe(
        Category::query()
            ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', 'hand-protection'))
            ->value('id'),
    );

    Storage::disk(config('filesystems.default'))
        ->assertExists('catalog-demo/categories/head-protection.jpg');
    Storage::disk(config('filesystems.default'))
        ->assertExists('catalog-demo/products/apex-safety-helmet.jpg');
});
