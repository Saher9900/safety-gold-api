<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ProductResource;
use App\Actions\Catalog\ValidateProductFilters;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

final class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = Validator::make($request->query(), [
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'category' => ['sometimes', 'nullable', 'string', 'max:255'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filter_values' => ['sometimes', 'nullable', 'array'],
            'filter_values.*' => ['integer', 'distinct', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $locale = (string) $request->attributes->get('api.locale', 'en');
        $currency = (string) $request->attributes->get('api.currency', 'EGP');
        $filterValueIds = array_values(array_map(
            static fn (mixed $id): int => (int) $id,
            $validated['filter_values'] ?? [],
        ));

        $products = Product::query()
            ->where('is_active', true)
            ->whereHas('translations', fn ($query) => $query->where('locale', $locale))
            ->with([
                'category.translations' => fn ($query) => $query->where('locale', $locale),
                'brand',
                'translations' => fn ($query) => $query->where('locale', $locale),
                'images' => fn ($query) => $query
                    ->whereNull('product_variant_id')
                    ->orderBy('sort_order')
                    ->orderBy('id'),
                'variants' => fn ($query) => $query
                    ->where('is_active', true)
                    ->with([
                        'prices' => fn ($priceQuery) => $priceQuery->where('currency', $currency),
                    ]),
                'filterValues.attribute.translations' => fn ($query) => $query->where('locale', $locale),
                'filterValues.translations' => fn ($query) => $query->where('locale', $locale),
            ])
            ->when(isset($validated['search']), function ($query) use ($validated, $locale): void {
                $search = trim($validated['search'] ?? '');
                if ($search !== '') {
                    $query->whereHas('translations', fn ($translationQuery) => $translationQuery
                        ->where('locale', $locale)
                        ->where(function ($nameQuery) use ($search): void {
                            $nameQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('description', 'like', "%{$search}%");
                        }));
                }
            })
            ->when(isset($validated['category']), function ($query) use ($validated, $locale): void {
                $category = trim($validated['category'] ?? '');
                if ($category !== '') {
                    $query->whereHas('category.translations', fn ($translationQuery) => $translationQuery
                        ->where('locale', $locale)
                        ->where('slug', $category));
                }
            })
            ->when(isset($validated['brand']), function ($query) use ($validated): void {
                $brand = trim($validated['brand'] ?? '');
                if ($brand !== '') {
                    $query->whereHas('brand', fn ($brandQuery) => $brandQuery
                        ->where('is_active', true)
                        ->where('slug', $brand));
                }
            })
            ->when($filterValueIds !== [], function ($query) use ($filterValueIds, $validated, $locale): void {
                $categorySlug = trim($validated['category'] ?? '');

                if ($categorySlug === '') {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'category' => 'A category is required when filtering by filter values.',
                    ]);
                }

                $category = Category::query()
                    ->whereHas('translations', fn ($translationQuery) => $translationQuery
                        ->where('locale', $locale)
                        ->where('slug', $categorySlug))
                    ->first();

                if ($category === null) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'category' => 'The selected product category does not exist.',
                    ]);
                }

                app(ValidateProductFilters::class)->validateForCategory(
                    (int) $category->getKey(),
                    $filterValueIds,
                );

                $attributeIds = DB::table('product_filter_values')
                    ->whereIn('id', $filterValueIds)
                    ->pluck('product_filter_attribute_id')
                    ->map(static fn (int|string $id): int => (int) $id)
                    ->unique()
                    ->values();

                foreach ($attributeIds as $attributeId) {
                    $valueIdsForAttribute = DB::table('product_filter_values')
                        ->whereIn('id', $filterValueIds)
                        ->where('product_filter_attribute_id', $attributeId)
                        ->pluck('id');

                    $query->whereHas('filterValues', fn ($filterQuery) => $filterQuery
                        ->whereIn('id', $valueIdsForAttribute));
                }
            })
            ->latest('id')
            ->paginate((int) ($validated['per_page'] ?? 15))
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(Request $request, string $slug): ProductResource
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');
        $currency = (string) $request->attributes->get('api.currency', 'EGP');

        $product = Product::query()
            ->where('is_active', true)
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', $locale)
                ->where('slug', $slug))
            ->with([
                'category.translations' => fn ($query) => $query->where('locale', $locale),
                'brand',
                'translations' => fn ($query) => $query->where('locale', $locale),
                'images' => fn ($query) => $query
                    ->orderBy('sort_order')
                    ->orderBy('id'),
                'variants' => fn ($query) => $query
                    ->where('is_active', true)
                    ->with([
                        'prices' => fn ($priceQuery) => $priceQuery->where('currency', $currency),
                        'optionValues.option',
                        'images' => fn ($imageQuery) => $imageQuery
                            ->orderBy('sort_order')
                            ->orderBy('id'),
                    ]),
                'specifications.translations' => fn ($query) => $query->where('locale', $locale),
                'filterValues.attribute.translations' => fn ($query) => $query->where('locale', $locale),
                'filterValues.translations' => fn ($query) => $query->where('locale', $locale),
            ])
            ->firstOrFail();

        return new ProductResource($product);
    }
}
