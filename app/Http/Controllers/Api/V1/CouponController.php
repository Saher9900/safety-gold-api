<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CouponController extends Controller
{
    public function validateCoupon(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ])->validate();

        $currency = (string) $request->attributes->get('api.currency', 'EGP');
        $coupon = Coupon::query()
            ->where('code', Str::upper(trim($validated['code'])))
            ->first();
        $now = now();

        $invalid = $coupon === null
            || ! $coupon->is_active
            || ($coupon->currency !== null && $coupon->currency !== $currency)
            || ($coupon->starts_at !== null && $coupon->starts_at->isAfter($now))
            || ($coupon->expires_at !== null && $coupon->expires_at->isBefore($now))
            || ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit)
            || (float) $validated['subtotal'] < (float) $coupon->minimum_subtotal;

        if ($invalid) {
            throw ValidationException::withMessages([
                'code' => 'The coupon is invalid or not available.',
            ]);
        }

        $discount = $coupon->type === 'percentage'
            ? (float) $validated['subtotal'] * (float) $coupon->value / 100
            : (float) $coupon->value;
        $discount = min((float) $validated['subtotal'], $discount);

        return response()->json([
            'data' => [
                'code' => $coupon->code,
                'type' => $coupon->type,
                'currency' => $coupon->currency ?? $currency,
                'discount' => number_format($discount, 2, '.', ''),
            ],
        ]);
    }
}
