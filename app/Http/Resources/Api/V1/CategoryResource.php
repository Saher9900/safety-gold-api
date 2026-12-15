<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Category */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');
        $translation = $this->resource->translations
            ->first(fn ($item) => $item->locale === $locale);

        return [
            'id' => (int) $this->resource->getKey(),
            'name' => $translation?->name,
            'slug' => $translation?->slug,
            'description' => $translation?->description,
            'image_path' => $this->image_path,
            'image_url' => $this->imageUrl($this->resource->image_path),
            'parent_id' => $this->parent_id === null ? null : (int) $this->parent_id,
            'sort_order' => (int) $this->sort_order,
            'children' => $this->relationLoaded('children')
                ? CategoryResource::collection($this->children)->resolve($request)
                : [],
        ];
    }

    private function imageUrl(?string $imagePath): ?string
    {
        if ($imagePath === null || $imagePath === '') {
            return null;
        }

        if (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')) {
            return $imagePath;
        }

        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';

        return $disk === 'public'
                ? asset('storage/'.$imagePath)
                : Storage::disk($disk)->url($imagePath);
    }
}
