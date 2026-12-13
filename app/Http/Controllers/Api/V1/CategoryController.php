<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Models\ProductFilterAttribute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');

        $categories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->whereHas('translations', fn ($query) => $query->where('locale', $locale))
            ->with([
                'translations' => fn ($query) => $query->where('locale', $locale),
                'children' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->whereHas('translations', fn ($childQuery) => $childQuery->where('locale', $locale))
                    ->with([
                        'translations' => fn ($translationQuery) => $translationQuery->where('locale', $locale),
                        'children' => fn ($grandchildQuery) => $grandchildQuery
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->orderBy('id')
                            ->whereHas('translations', fn ($childQuery) => $childQuery->where('locale', $locale))
                            ->with(['translations' => fn ($translationQuery) => $translationQuery->where('locale', $locale)]),
                    ]),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function show(Request $request, string $slug): CategoryResource
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');

        $category = Category::query()
            ->where('is_active', true)
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', $locale)
                ->where('slug', $slug))
            ->with([
                'translations' => fn ($query) => $query->where('locale', $locale),
                'children' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->whereHas('translations', fn ($childQuery) => $childQuery->where('locale', $locale))
                    ->with(['translations' => fn ($translationQuery) => $translationQuery->where('locale', $locale)]),
            ])
            ->firstOrFail();

        return new CategoryResource($category);
    }

    public function filters(Request $request, string $slug): JsonResponse
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');

        $category = Category::query()
            ->where('is_active', true)
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', $locale)
                ->where('slug', $slug))
            ->with(['translations' => fn ($query) => $query->where('locale', $locale)])
            ->firstOrFail();

        $categoryIds = [(int) $category->getKey()];
        $parent = $category->parent;

        while ($parent !== null) {
            $categoryIds[] = (int) $parent->getKey();
            $parent = $parent->parent;
        }

        $attributes = ProductFilterAttribute::query()
            ->where('is_active', true)
            ->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $categoryIds))
            ->with([
                'translations' => fn ($query) => $query->where('locale', $locale),
                'values' => fn ($query) => $query
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->with(['translations' => fn ($translationQuery) => $translationQuery->where('locale', $locale)]),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $data = $attributes->map(function (ProductFilterAttribute $attribute) use ($locale): array {
            $translation = $attribute->translations
                ->first(fn ($item) => $item->locale === $locale);

            return [
                'code' => $attribute->code,
                'label' => $translation?->label,
                'values' => $attribute->values->map(function ($value) use ($locale): array {
                    $translation = $value->translations
                        ->first(fn ($item) => $item->locale === $locale);

                    return [
                        'id' => (int) $value->getKey(),
                        'value' => $value->value,
                        'label' => $translation?->label ?? $value->value,
                    ];
                })->values()->all(),
            ];
        });

        return response()->json(['data' => $data]);
    }
}
