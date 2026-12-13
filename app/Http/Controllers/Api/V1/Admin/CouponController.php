<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreCouponRequest;
use App\Http\Resources\Api\V1\Admin\AdminCouponResource;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

final class CouponController extends Controller
{
    public function index(): JsonResponse
    {
        $coupons = Coupon::query()->latest('id')->paginate(20)->withQueryString();

        return AdminCouponResource::collection($coupons)->response();
    }

    public function store(StoreCouponRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $coupon = Coupon::query()->create([
            'code' => Str::upper(trim($validated['code'])),
            'type' => $validated['type'],
            'currency' => $validated['currency'] ?? null,
            'value' => $validated['value'],
            'minimum_subtotal' => $validated['minimum_subtotal'] ?? 0,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'used_count' => 0,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return (new AdminCouponResource($coupon))->response($request)->setStatusCode(201);
    }
}
