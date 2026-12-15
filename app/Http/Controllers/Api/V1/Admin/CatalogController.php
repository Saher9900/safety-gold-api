<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreBrandRequest;
use App\Http\Requests\Api\V1\Admin\AttachProductImageRequest;
use App\Http\Requests\Api\V1\Admin\StoreCategoryRequest;
use App\Http\Requests\Api\V1\Admin\StoreProductRequest;
use App\Http\Requests\Api\V1\Admin\StoreVariantRequest;
use App\Http\Requests\Api\V1\Admin\UpdateVariantRequest;
use App\Http\Resources\Api\V1\Admin\AdminVariantResource;
use App\Http\Resources\Api\V1\Admin\AdminProductImageResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\VariantPrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CatalogController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');
        $categories = Category::query()
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static function ($category) use ($locale): array {
                $translation = $category->translations
                    ->first(fn ($item) => $item->locale === $locale);

                return [
                    'id' => (int) $category->id,
                    'name' => $translation?->name,
                    'slug' => $translation?->slug,
                    'description' => $translation?->description,
                    'image_path' => $category->image_path,
                    'parent_id' => $category->parent_id === null ? null : (int) $category->parent_id,
                    'sort_order' => (int) $category->sort_order,
                    'is_active' => (bool) $category->is_active,
                ];
            });

        return response()->json(['data' => $categories]);
    }

    public function products(Request $request): JsonResponse
    {
        $products = Product::query()
            ->with([
                'translations',
                'category.translations',
                'brand',
                'variants.prices',
                'images',
            ])
            ->orderBy('id')
            ->paginate(min(max($request->integer('per_page', 100), 1), 100))
            ->withQueryString();

        return ProductResource::collection($products)->response();
    }

    public function brands(): JsonResponse
    {
        $brands = Brand::query()->withCount('products')->orderBy('name')->paginate(20)->withQueryString();

        return response()->json([
            'data' => $brands->getCollection(),
            'links' => $brands->linkCollection(),
            'meta' => [
                'current_page' => $brands->currentPage(),
                'last_page' => $brands->lastPage(),
                'per_page' => $brands->perPage(),
                'total' => $brands->total(),
            ],
        ]);
    }

    public function storeBrand(StoreBrandRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $brand = Brand::query()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? Str::slug($validated['name']),
            'logo_path' => $validated['logo_path'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json(['data' => $brand], 201);
    }

    public function updateBrand(StoreBrandRequest $request, Brand $brand): JsonResponse
    {
        $validated = $request->validated();
        $brand->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? Str::slug($validated['name']),
            'logo_path' => $validated['logo_path'] ?? $brand->logo_path,
            'is_active' => $validated['is_active'] ?? $brand->is_active,
        ]);

        return response()->json(['data' => $brand->fresh()]);
    }

    public function destroyBrand(Brand $brand): JsonResponse
    {
        $brand->delete();

        return response()->json(['message' => 'Brand deleted.']);
    }

    public function storeCategory(StoreCategoryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $locale = $validated['locale'] ?? 'en';

        $category = DB::transaction(function () use ($validated, $locale): Category {
            $category = Category::query()->create([
                'parent_id' => $validated['parent_id'] ?? null,
                'image_path' => $validated['image_path'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'sort_order' => $validated['sort_order'] ?? 0,
            ]);

            CategoryTranslation::query()->create([
                'category_id' => $category->getKey(),
                'locale' => $locale,
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
                'description' => $validated['description'] ?? null,
            ]);

            return $category;
        });

        return response()->json(['data' => $category->load('translations')], 201);
    }

    public function updateCategory(StoreCategoryRequest $request, Category $category): JsonResponse
    {
        $validated = $request->validated();
        $locale = $validated['locale'] ?? 'en';
        $parentId = $validated['parent_id'] ?? null;
        $ancestorId = $parentId;
        while ($ancestorId !== null) {
            if ((int) $ancestorId === (int) $category->getKey()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'parent_id' => 'A category cannot be nested under itself or one of its descendants.',
                ]);
            }
            $ancestorId = Category::query()->whereKey($ancestorId)->value('parent_id');
        }

        DB::transaction(function () use ($category, $validated, $locale): void {
            $category->update([
                'parent_id' => $validated['parent_id'] ?? null,
                'image_path' => \array_key_exists('image_path', $validated)
                    ? $validated['image_path']
                    : $category->image_path,
                'is_active' => $validated['is_active'] ?? $category->is_active,
                'sort_order' => $validated['sort_order'] ?? $category->sort_order,
            ]);

            CategoryTranslation::query()->updateOrCreate(
                ['category_id' => $category->getKey(), 'locale' => $locale],
                [
                    'name' => $validated['name'],
                    'slug' => Str::slug($validated['name']),
                    'description' => $validated['description'] ?? null,
                ],
            );
        });

        return response()->json(['data' => $category->fresh()->load('translations')]);
    }

    public function destroyCategory(Category $category): JsonResponse
    {
        if (
            $category->children()->exists()
            || Product::query()->where('category_id', $category->getKey())->exists()
        ) {
            return response()->json([
                'message' => "Move or delete this category's products and subcategories before deleting it.",
            ], 409);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted.']);
    }

    public function storeProduct(StoreProductRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $locale = $validated['locale'] ?? 'en';

        $product = DB::transaction(function () use ($validated, $locale): Product {
            $product = Product::query()->create([
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'] ?? null,
                'country_of_origin' => $validated['country_of_origin'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            ProductTranslation::query()->create([
                'product_id' => $product->getKey(),
                'locale' => $locale,
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
                'description' => $validated['description'] ?? null,
            ]);

            return $product;
        });

        return response()->json(['data' => $product->load('translations')], 201);
    }

    public function updateProduct(StoreProductRequest $request, Product $product): JsonResponse
    {
        $validated = $request->validated();
        $locale = $validated['locale'] ?? 'en';

        DB::transaction(function () use ($product, $validated, $locale): void {
            $product->update([
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'] ?? null,
                'country_of_origin' => $validated['country_of_origin'] ?? null,
                'is_active' => $validated['is_active'] ?? $product->is_active,
            ]);

            ProductTranslation::query()->updateOrCreate(
                ['product_id' => $product->getKey(), 'locale' => $locale],
                [
                    'name' => $validated['name'],
                    'slug' => Str::slug($validated['name']),
                    'description' => $validated['description'] ?? null,
                ],
            );
        });

        return response()->json(['data' => $product->fresh()->load('translations')]);
    }

    public function destroyProduct(Product $product): JsonResponse
    {
        $isInCart = DB::table('cart_items')
            ->join('product_variants', 'product_variants.id', '=', 'cart_items.product_variant_id')
            ->where('product_variants.product_id', $product->getKey())
            ->exists();

        if ($isInCart) {
            return response()->json([
                'message' => "Remove this product from customers' carts before deleting it.",
            ], 409);
        }

        $product->delete();

        return response()->json(['message' => 'Product deleted.']);
    }

    public function variants(Product $product): JsonResponse
    {
        $variants = $product->variants()->with('prices')->orderBy('id')->get();

        return response()->json([
            'data' => AdminVariantResource::collection($variants)->resolve(request()),
        ]);
    }

    public function storeVariant(StoreVariantRequest $request, Product $product): JsonResponse
    {
        $validated = $request->validated();

        $variant = DB::transaction(function () use ($product, $validated): ProductVariant {
            $variant = ProductVariant::query()->create([
                'product_id' => $product->getKey(),
                'sku' => $validated['sku'],
                'stock_quantity' => $validated['stock_quantity'] ?? 0,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            foreach ($validated['prices'] as $price) {
                VariantPrice::query()->updateOrCreate(
                    [
                        'product_variant_id' => $variant->getKey(),
                        'currency' => strtoupper($price['currency']),
                    ],
                    ['amount' => number_format((float) $price['amount'], 2, '.', '')],
                );
            }

            return $variant;
        });

        return (new AdminVariantResource($variant->load('prices')))
            ->response($request)
            ->setStatusCode(201);
    }

    public function updateVariant(UpdateVariantRequest $request, ProductVariant $variant): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($variant, $validated): void {
            $updates = array_filter([
                'sku' => $validated['sku'] ?? null,
                'stock_quantity' => $validated['stock_quantity'] ?? null,
                'is_active' => $validated['is_active'] ?? null,
            ], static fn (mixed $value): bool => $value !== null);
            $variant->update($updates);

            if (\array_key_exists('prices', $validated)) {
                $currencies = array_map(
                    static fn (array $price): string => strtoupper($price['currency']),
                    $validated['prices'],
                );
                $variant->prices()->whereNotIn('currency', $currencies)->delete();

                foreach ($validated['prices'] as $price) {
                    VariantPrice::query()->updateOrCreate(
                        [
                            'product_variant_id' => $variant->getKey(),
                            'currency' => strtoupper($price['currency']),
                        ],
                        ['amount' => number_format((float) $price['amount'], 2, '.', '')],
                    );
                }
            }
        });

        return (new AdminVariantResource($variant->fresh()->load('prices')))->response($request);
    }

    public function destroyVariant(ProductVariant $variant): JsonResponse
    {
        if (DB::table('cart_items')->where('product_variant_id', $variant->getKey())->exists()) {
            return response()->json([
                'message' => "Remove this variant from customers' carts before deleting it.",
            ], 409);
        }

        $variant->delete();

        return response()->json(['message' => 'Variant deleted.']);
    }

    public function images(Product $product): JsonResponse
    {
        $images = $product->images()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return AdminProductImageResource::collection($images)->response();
    }

    public function storeImage(AttachProductImageRequest $request, Product $product): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['product_variant_id'])) {
            $variant = ProductVariant::query()
                ->whereKey((int) $validated['product_variant_id'])
                ->where('product_id', $product->getKey())
                ->first();

            if ($variant === null) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'product_variant_id' => 'The selected variant does not belong to this product.',
                ]);
            }
        }

        $image = ProductImage::query()->create([
            'product_id' => $product->getKey(),
            'product_variant_id' => $validated['product_variant_id'] ?? null,
            'storage_path' => $validated['storage_path'],
            'alt_text_en' => $validated['alt_text_en'] ?? null,
            'alt_text_ar' => $validated['alt_text_ar'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return (new AdminProductImageResource($image))
            ->response($request)
            ->setStatusCode(201);
    }

    public function destroyImage(ProductImage $image): JsonResponse
    {
        $image->delete();

        return response()->json(['message' => 'Product image deleted.']);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $validated = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'folder' => ['sometimes', 'string', 'regex:/^[a-zA-Z0-9_-]+$/', 'max:50'],
        ], [
            'image.image' => 'The uploaded file must be an image.',
        ])->validate();

        $folder = $validated['folder'] ?? 'products';
        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
        $path = $request->file('image')->store($folder, $disk);

        return response()->json([
            'data' => [
                'storage_path' => $path,
                'url' => $disk === 'public'
                    ? asset('storage/'.$path)
                    : \Illuminate\Support\Facades\Storage::disk($disk)->url($path),
            ],
        ], 201);
    }
}
