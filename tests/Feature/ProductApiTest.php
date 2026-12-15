<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Product;
use App\Models\ProductFilterAttribute;
use App\Models\ProductFilterAttributeTranslation;
use App\Models\ProductFilterValue;
use App\Models\ProductFilterValueTranslation;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductSpecificationTranslation;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use App\Models\VariantPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('product index returns localized active products with pagination and filters', function (): void {
    $category = Category::factory()->create();
    CategoryTranslation::factory()->for($category)->create([
        'locale' => 'en',
        'name' => 'Head Protection',
        'slug' => 'head-protection',
    ]);
    $brand = Brand::factory()->create([
        'name' => 'Apex',
        'slug' => 'apex',
    ]);

    $product = Product::factory()->for($category)->for($brand)->create();
    ProductTranslation::factory()->for($product)->create([
        'locale' => 'en',
        'name' => 'Apex Safety Helmet',
        'slug' => 'apex-safety-helmet',
        'description' => 'Vented industrial helmet',
    ]);
    ProductImage::factory()->for($product)->create([
        'storage_path' => 'products/helmet.webp',
        'sort_order' => 0,
    ]);

    $otherProduct = Product::factory()->for(Category::factory())->create([
        'is_active' => false,
    ]);
    ProductTranslation::factory()->for($otherProduct)->create([
        'locale' => 'en',
        'name' => 'Hidden Helmet',
        'slug' => 'hidden-helmet',
    ]);

    $this->getJson('/api/v1/products?locale=en&currency=EGP&category=head-protection&brand=apex&search=helmet')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Apex Safety Helmet')
        ->assertJsonPath('data.0.category.slug', 'head-protection')
        ->assertJsonPath('data.0.brand.slug', 'apex')
        ->assertJsonPath('data.0.images.0.storage_path', asset('storage/products/helmet.webp'))
        ->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);

    $this->getJson('/api/v1/products?locale=en&per_page=1')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 1);
});

test('product show returns localized detail with variant currency and stock', function (): void {
    $category = Category::factory()->create();
    CategoryTranslation::factory()->for($category)->create([
        'locale' => 'ar',
        'name' => 'حماية العين',
        'slug' => 'eye-protection-ar',
    ]);
    $brand = Brand::factory()->create([
        'name' => 'SafePro',
        'slug' => 'safepro',
    ]);
    $product = Product::factory()->for($category)->for($brand)->create([
        'country_of_origin' => 'Spain',
    ]);
    ProductTranslation::factory()->for($product)->create([
        'locale' => 'ar',
        'name' => 'نظارة السلامة',
        'slug' => 'safety-goggles-ar',
        'description' => 'نظارة مقاومة للصدمات',
    ]);
    $variant = ProductVariant::factory()->for($product)->create([
        'sku' => 'SG-EYE-AR',
        'stock_quantity' => 8,
    ]);
    VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'USD',
        'amount' => '12.50',
    ]);
    ProductImage::factory()->for($product)->create([
        'storage_path' => 'products/goggles.webp',
        'alt_text_ar' => 'نظارة السلامة',
    ]);

    $this->getJson('/api/v1/products/safety-goggles-ar?locale=ar&currency=USD')
        ->assertOk()
        ->assertJsonPath('data.name', 'نظارة السلامة')
        ->assertJsonPath('data.country_of_origin', 'Spain')
        ->assertJsonPath('data.category.slug', 'eye-protection-ar')
        ->assertJsonPath('data.brand.slug', 'safepro')
        ->assertJsonPath('data.images.0.alt_text', 'نظارة السلامة')
        ->assertJsonPath('data.variants.0.sku', 'SG-EYE-AR')
        ->assertJsonPath('data.variants.0.stock_quantity', 8)
        ->assertJsonPath('data.variants.0.is_in_stock', true)
        ->assertJsonPath('data.variants.0.price', '12.50')
        ->assertJsonPath('data.variants.0.currency', 'USD');

    $this->getJson('/api/v1/products/missing?locale=en')
        ->assertNotFound();
});

test('category filter endpoint returns inherited localized attributes and values', function (): void {
    $root = Category::factory()->create();
    $child = Category::factory()->for($root, 'parent')->create();

    CategoryTranslation::factory()->for($root)->create([
        'locale' => 'en',
        'name' => 'Protection',
        'slug' => 'protection',
    ]);
    CategoryTranslation::factory()->for($child)->create([
        'locale' => 'en',
        'name' => 'Head Protection',
        'slug' => 'head-protection',
    ]);

    $attribute = ProductFilterAttribute::factory()->create([
        'code' => 'safety_standard',
    ]);
    ProductFilterAttributeTranslation::factory()
        ->for($attribute, 'attribute')
        ->create([
            'locale' => 'en',
            'label' => 'Safety standard',
        ]);
    $value = ProductFilterValue::factory()
        ->for($attribute, 'attribute')
        ->create([
            'value' => 'EN 397',
        ]);
    ProductFilterValueTranslation::factory()
        ->for($value, 'filterValue')
        ->create([
            'locale' => 'en',
            'label' => 'EN 397 Industrial',
        ]);

    $root->filterAttributes()->attach($attribute);

    $this->getJson('/api/v1/categories/head-protection/filters?locale=en')
        ->assertOk()
        ->assertJsonPath('data.0.code', 'safety_standard')
        ->assertJsonPath('data.0.label', 'Safety standard')
        ->assertJsonPath('data.0.values.0.id', $value->id)
        ->assertJsonPath('data.0.values.0.label', 'EN 397 Industrial');
});

test('product detail includes localized specifications and filter values', function (): void {
    $category = Category::factory()->create();
    $attribute = ProductFilterAttribute::factory()->create([
        'code' => 'shell_material',
    ]);
    ProductFilterAttributeTranslation::factory()
        ->for($attribute, 'attribute')
        ->create([
            'locale' => 'en',
            'label' => 'Shell material',
        ]);
    $filterValue = ProductFilterValue::factory()
        ->for($attribute, 'attribute')
        ->create([
            'value' => 'ABS',
        ]);
    ProductFilterValueTranslation::factory()
        ->for($filterValue, 'filterValue')
        ->create([
            'locale' => 'en',
            'label' => 'ABS polymer',
        ]);

    $product = Product::factory()->for($category)->create();
    $product->filterValues()->attach($filterValue);
    ProductTranslation::factory()->for($product)->create([
        'locale' => 'en',
        'name' => 'Industrial Helmet',
        'slug' => 'industrial-helmet',
    ]);

    $specification = ProductSpecification::factory()->for($product)->create([
        'sort_order' => 1,
    ]);
    ProductSpecificationTranslation::factory()
        ->for($specification, 'specification')
        ->create([
            'locale' => 'en',
            'label' => 'Shell material',
            'value' => 'ABS',
        ]);

    $this->getJson('/api/v1/products/industrial-helmet?locale=en')
        ->assertOk()
        ->assertJsonPath('data.specifications.0.label', 'Shell material')
        ->assertJsonPath('data.specifications.0.value', 'ABS')
        ->assertJsonPath('data.filters.0.code', 'shell_material')
        ->assertJsonPath('data.filters.0.display_value', 'ABS polymer');
});

test('product index filters by category filter values', function (): void {
    $category = Category::factory()->create();
    CategoryTranslation::factory()->for($category)->create([
        'locale' => 'en',
        'name' => 'Head Protection',
        'slug' => 'head-protection',
    ]);
    $attribute = ProductFilterAttribute::factory()->create([
        'code' => 'safety_standard',
    ]);
    $value = ProductFilterValue::factory()->for($attribute, 'attribute')->create([
        'value' => 'EN 397',
    ]);
    $category->filterAttributes()->attach($attribute);

    $matching = Product::factory()->for($category)->create();
    $matching->filterValues()->attach($value);
    ProductTranslation::factory()->for($matching)->create([
        'locale' => 'en',
        'name' => 'Matching Helmet',
        'slug' => 'matching-helmet',
    ]);

    $nonMatching = Product::factory()->for($category)->create();
    ProductTranslation::factory()->for($nonMatching)->create([
        'locale' => 'en',
        'name' => 'Other Helmet',
        'slug' => 'other-helmet',
    ]);

    $this->getJson('/api/v1/products?locale=en&category=head-protection&filter_values[]='.$value->id)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'matching-helmet');
});
