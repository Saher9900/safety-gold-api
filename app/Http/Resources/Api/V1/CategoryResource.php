<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'parent_id' => $this->parent_id === null ? null : (int) $this->parent_id,
            'sort_order' => (int) $this->sort_order,
            'children' => $this->relationLoaded('children')
                ? CategoryResource::collection($this->children)->resolve($request)
                : [],
        ];
    }
}
