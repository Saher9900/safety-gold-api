<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariant */
final class AdminVariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->resource->getKey(),
            'sku' => $this->sku,
            'stock_quantity' => (int) $this->stock_quantity,
            'is_active' => $this->is_active,
            'prices' => $this->relationLoaded('prices')
                ? $this->prices->map(fn ($price) => [
                    'id' => (int) $price->getKey(),
                    'currency' => $price->currency,
                    'amount' => $price->amount,
                ])->values()
                : [],
        ];
    }
}
