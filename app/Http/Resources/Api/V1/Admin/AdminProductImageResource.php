<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductImage */
final class AdminProductImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->resource->getKey(),
            'product_id' => (int) $this->product_id,
            'product_variant_id' => $this->product_variant_id === null
                ? null
                : (int) $this->product_variant_id,
            'storage_path' => $this->storage_path,
            'url' => $this->storageUrl(),
            'alt_text_en' => $this->alt_text_en,
            'alt_text_ar' => $this->alt_text_ar,
            'sort_order' => (int) $this->sort_order,
        ];
    }

    private function storageUrl(): string
    {
        if (
            str_starts_with($this->storage_path, 'http://')
            || str_starts_with($this->storage_path, 'https://')
        ) {
            return $this->storage_path;
        }

        $disk = config('filesystems.default') === 's3'
            ? 's3'
            : 'public';

        return $disk === 'public'
            ? asset('storage/'.$this->storage_path)
            : \Illuminate\Support\Facades\Storage::disk($disk)->url($this->storage_path);
    }
}
