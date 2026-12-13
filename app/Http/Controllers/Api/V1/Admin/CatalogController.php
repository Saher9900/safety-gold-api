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

            foreach ($validated['prices'] ?? [] as $price) {
                VariantPrice::query()->updateOrCreate(
                    [
                        'product_variant_id' => $variant->getKey(),
                        'currency' => strtoupper($price['currency']),
                    ],
                    ['amount' => number_format((float) $price['amount'], 2, '.', '')],
                );
            }
        });

        return (new AdminVariantResource($variant->fresh()->load('prices')))->response($request);
    }

    public function destroyVariant(ProductVariant $variant): JsonResponse
    {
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
