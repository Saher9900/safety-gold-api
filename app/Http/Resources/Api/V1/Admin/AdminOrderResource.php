<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
final class AdminOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->resource->getKey(),
            'number' => $this->number,
            'customer' => [
                'id' => (int) $this->user_id,
                'name' => $this->relationLoaded('user') ? $this->user->name : null,
                'email' => $this->relationLoaded('user') ? $this->user->email : null,
            ],
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'currency' => $this->currency,
            'total' => $this->total,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
