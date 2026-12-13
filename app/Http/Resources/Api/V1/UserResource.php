<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $_request): array
    {
        $emailVerifiedAt = $this->resource->getAttribute('email_verified_at');
        $createdAt = $this->resource->getAttribute('created_at');
        $updatedAt = $this->resource->getAttribute('updated_at');

        return [
            'id' => (int) $this->resource->getKey(),
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'is_active' => $this->is_active,
            'email_verified_at' => $emailVerifiedAt instanceof CarbonInterface
                ? $emailVerifiedAt->toISOString()
                : null,
            'created_at' => $createdAt instanceof CarbonInterface
                ? $createdAt->toISOString()
                : null,
            'updated_at' => $updatedAt instanceof CarbonInterface
                ? $updatedAt->toISOString()
                : null,
        ];
    }
}
