<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Coupon */
final class AdminCouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->resource->getKey(),
            'code' => $this->code,
            'type' => $this->type,
            'currency' => $this->currency,
            'value' => $this->value,
            'minimum_subtotal' => $this->minimum_subtotal,
            'usage_limit' => $this->usage_limit,
            'used_count' => $this->used_count,
            'starts_at' => $this->starts_at?->toISOString(),
            'expires_at' => $this->expires_at?->toISOString(),
            'is_active' => $this->is_active,
        ];
    }
}
