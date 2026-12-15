<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductSpecificationTranslation;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use App\Models\VariantPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ProductionDemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $manifestPath = __DIR__.'/data/catalog-demo.json';
        $manifestContents = file_get_contents($manifestPath);

        if ($manifestContents === false) {
            throw new RuntimeException('Could not read the demo catalog manifest.');
        }

        $catalog = json_decode($manifestContents, true, flags: JSON_THROW_ON_ERROR);
        $assetDirectory = __DIR__.'/data/assets';
        $disk = Storage::disk();

        foreach (['categories', 'products'] as $kind) {
            foreach ($catalog[$kind] as $entry) {
                $imageEntries = $kind === 'categories' ? [$entry] : $entry['images'];

                foreach ($imageEntries as $image) {
                    $assetPath = $image['image_asset'] ?? $image['asset'];
                    $sourcePath = $assetDirectory.'/'.$assetPath;
                    $contents = file_get_contents($sourcePath);

                    if ($contents === false) {
                        throw new RuntimeException("Could not read demo catalog image [{$assetPath}].");
                    }

                    $storagePath = $kind === 'categories'
                        ? "catalog-demo/categories/{$entry['slug']}.jpg"
                        : 'catalog-demo/products/'.basename($assetPath);

                    if (! $disk->put($storagePath, $contents)) {
                        throw new RuntimeException("Could not store demo catalog image [{$storagePath}].");
                    }
                }
            }
        }

        DB::transaction(function () use ($catalog): void {
            $categories = [];

            foreach ($catalog['categories'] as $data) {
                $english = collect($data['translations'])->firstWhere('locale', 'en');
                $categoryId = CategoryTranslation::query()
                    ->where('locale', 'en')
                    ->where('slug', $data['slug'])
                    ->value('category_id');
                $parentId = $data['parent_slug'] === null
                    ? null
                    : ($categories[$data['parent_slug']]->getKey() ?? null);

                if ($data['parent_slug'] !== null && $parentId === null) {
                    throw new RuntimeException("Parent category [{$data['parent_slug']}] must be seeded first.");
                }

                $category = $categoryId === null
                    ? new Category
                    : Category::query()->findOrFail($categoryId);
                $category->fill([
                    'parent_id' => $parentId,
                    'image_path' => "catalog-demo/categories/{$data['slug']}.jpg",
                    'is_active' => $data['is_active'],
                    'sort_order' => $data['sort_order'],
                ]);
                $category->save();
                $categories[$english['slug']] = $category;

                foreach ($data['translations'] as $translation) {
                    CategoryTranslation::query()->updateOrCreate(
                        [
                            'category_id' => $category->getKey(),
                            'locale' => $translation['locale'],
                        ],
                        [
                            'name' => $translation['name'],
                            'slug' => $translation['slug'],
                            'description' => $translation['description'],
                        ],
                    );
                }
            }

            $brands = [];
            foreach ($catalog['brands'] as $data) {
                $brand = Brand::query()->updateOrCreate(
                    ['slug' => $data['slug']],
                    [
                        'name' => $data['name'],
                        'logo_path' => $data['logo_path'],
                        'is_active' => $data['is_active'],
                    ],
                );
                $brands[$brand->slug] = $brand;
            }

            foreach ($catalog['products'] as $data) {
                $english = collect($data['translations'])->firstWhere('locale', 'en');
                $productId = ProductTranslation::query()
                    ->where('locale', 'en')
                    ->where('slug', $english['slug'])
                    ->value('product_id');
                $product = $productId === null
                    ? new Product
                    : Product::query()->findOrFail($productId);
                $product->fill([
                    'category_id' => $categories[$data['category_slug']]->getKey(),
                    'brand_id' => $data['brand_slug'] === null
                        ? null
                        : $brands[$data['brand_slug']]->getKey(),
                    'country_of_origin' => $data['country_of_origin'],
                    'is_active' => $data['is_active'],
                ]);
                $product->save();

                foreach ($data['translations'] as $translation) {
                    ProductTranslation::query()->updateOrCreate(
                        [
                            'product_id' => $product->getKey(),
                            'locale' => $translation['locale'],
                        ],
                        [
                            'name' => $translation['name'],
                            'slug' => $translation['slug'],
                            'description' => $translation['description'],
                        ],
                    );
                }

                foreach ($data['variants'] as $variantData) {
                    $existingVariant = ProductVariant::query()
                        ->where('sku', $variantData['sku'])
                        ->first();

                    if ($existingVariant !== null && $existingVariant->product_id !== $product->getKey()) {
                        throw new RuntimeException("SKU [{$variantData['sku']}] is already assigned to a different product.");
                    }

                    $variant = ProductVariant::query()->updateOrCreate(
                        ['sku' => $variantData['sku']],
                        [
                            'product_id' => $product->getKey(),
                            'stock_quantity' => $variantData['stock_quantity'],
                            'is_active' => $variantData['is_active'],
                        ],
                    );

                    foreach ($variantData['prices'] as $price) {
                        VariantPrice::query()->updateOrCreate(
                            [
                                'product_variant_id' => $variant->getKey(),
                                'currency' => $price['currency'],
                            ],
                            ['amount' => $price['amount']],
                        );
                    }
                }

                foreach ($data['images'] as $image) {
                    $storagePath = 'catalog-demo/products/'.basename($image['asset']);

                    ProductImage::query()->updateOrCreate(
                        [
                            'product_id' => $product->getKey(),
                            'sort_order' => $image['sort_order'],
                        ],
                        [
                            'product_variant_id' => null,
                            'storage_path' => $storagePath,
                            'alt_text_en' => $image['alt_text_en'],
                            'alt_text_ar' => $image['alt_text_ar'],
                        ],
                    );
                }

                foreach ($data['specifications'] as $specificationData) {
                    $specification = ProductSpecification::query()->updateOrCreate(
                        [
                            'product_id' => $product->getKey(),
                            'sort_order' => $specificationData['sort_order'],
                        ],
                        [],
                    );

                    foreach ($specificationData['translations'] as $translation) {
                        ProductSpecificationTranslation::query()->updateOrCreate(
                            [
                                'product_specification_id' => $specification->getKey(),
                                'locale' => $translation['locale'],
                            ],
                            [
                                'label' => $translation['label'],
                                'value' => $translation['value'],
                            ],
                        );
                    }
                }
            }
        });

        $this->command?->info(sprintf(
            'Demo catalog seeded: %d categories, %d brands, and %d products.',
            count($catalog['categories']),
            count($catalog['brands']),
            count($catalog['products']),
        ));
    }
}
