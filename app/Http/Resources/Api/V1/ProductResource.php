<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');
        $currency = (string) $request->attributes->get('api.currency', 'EGP');
        $translation = $this->resource->translations
            ->first(fn ($item) => $item->locale === $locale);

        $variants = $this->relationLoaded('variants')
            ? $this->variants->map(fn ($variant) => [
                'id' => (int) $variant->getKey(),
                'sku' => $variant->sku,
                'stock_quantity' => (int) $variant->stock_quantity,
                'is_in_stock' => (int) $variant->stock_quantity > 0,
                'price' => $variant->relationLoaded('prices')
                    ? $variant->prices
                        ->first(fn ($price) => $price->currency === $currency)?->amount
                    : null,
                'currency' => $currency,
            ])->values()->all()
            : [];

        $category = $this->relationLoaded('category') && $this->category
            ? [
                'id' => (int) $this->category->getKey(),
                'name' => $this->category->translations
                    ->first(fn ($item) => $item->locale === $locale)?->name,
                'slug' => $this->category->translations
                    ->first(fn ($item) => $item->locale === $locale)?->slug,
            ]
            : null;

        $brand = $this->relationLoaded('brand') && $this->brand
            ? [
                'id' => (int) $this->brand->getKey(),
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
                'logo_path' => $this->brand->logo_path,
            ]
            : null;

        $images = $this->relationLoaded('images')
            ? $this->images->map(fn ($image) => [
                'id' => (int) $image->getKey(),
                'storage_path' => $this->imageUrl($image->storage_path),
                'alt_text' => $locale === 'ar' ? $image->alt_text_ar : $image->alt_text_en,
                'sort_order' => (int) $image->sort_order,
            ])->values()->all()
            : [];

        $specifications = $this->relationLoaded('specifications')
            ? $this->specifications->map(function ($specification) use ($locale): array {
                $translation = $specification->relationLoaded('translations')
                    ? $specification->translations
                        ->first(fn ($item) => $item->locale === $locale)
                    : null;

                return [
                    'id' => (int) $specification->getKey(),
                    'sort_order' => (int) $specification->sort_order,
                    'label' => $translation?->label,
                    'value' => $translation?->value,
                ];
            })->values()->all()
            : [];

        $filters = $this->relationLoaded('filterValues')
            ? $this->filterValues->map(function ($value) use ($locale): array {
                $attributeTranslation = $value->attribute->translations
                    ->first(fn ($item) => $item->locale === $locale);
                $valueTranslation = $value->translations
                    ->first(fn ($item) => $item->locale === $locale);

                return [
                    'code' => $value->attribute->code,
                    'label' => $attributeTranslation?->label,
                    'value' => $value->value,
                    'display_value' => $valueTranslation?->label ?? $value->value,
                ];
            })->values()->all()
            : [];

        return [
            'id' => (int) $this->resource->getKey(),
            'name' => $translation?->name,
            'slug' => $translation?->slug,
            'description' => $translation?->description,
            'country_of_origin' => $this->country_of_origin,
            'is_active' => (bool) $this->is_active,
            'category' => $category,
            'brand' => $brand,
            'images' => $images,
            'variants' => $variants,
            'specifications' => $specifications,
            'filters' => $filters,
        ];
    }

    private function imageUrl(string $storagePath): string
    {
        if (str_starts_with($storagePath, 'http://') || str_starts_with($storagePath, 'https://')) {
            return $storagePath;
        }

        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';

        return $disk === 'public'
            ? asset('storage/'.$storagePath)
            : \Illuminate\Support\Facades\Storage::disk($disk)->url($storagePath);
    }
}
