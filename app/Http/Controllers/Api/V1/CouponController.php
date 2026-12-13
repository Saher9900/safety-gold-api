<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ValidateCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CouponController extends Controller
{
    public function validateCoupon(ValidateCouponRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $currency = (string) $request->attributes->get('api.currency', 'EGP');
        $subtotal = null;

        $user = Auth::guard('sanctum')->user();

        if ($user !== null) {
            $cart = $user->cart()->with([
                'items.variant.prices',
            ])->first();

            $subtotal = '0.00';

            foreach ($cart?->items ?? [] as $item) {
                $price = $item->variant->prices
                    ->first(fn ($variantPrice) => $variantPrice->currency === $currency);

                if ($price === null) {
                    throw ValidationException::withMessages([
                        'code' => 'A cart item has no price in '.$currency.'.',
                    ]);
                }

                $subtotal = number_format(
                    (float) $subtotal + ((float) $price->amount * (int) $item->quantity),
                    2,
                    '.',
                    '',
                );
            }
        } elseif (isset($validated['subtotal'])) {
            $subtotal = number_format((float) $validated['subtotal'], 2, '.', '');
        }

        if ($subtotal === null) {
            throw ValidationException::withMessages([
                'code' => 'Sign in or provide the cart subtotal.',
            ]);
        }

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
            || (float) $subtotal < (float) $coupon->minimum_subtotal;

        if ($invalid) {
            throw ValidationException::withMessages([
                'code' => 'The coupon is invalid or not available.',
            ]);
        }

        $discount = $coupon->type === 'percentage'
            ? (float) $subtotal * (float) $coupon->value / 100
            : (float) $coupon->value;
        $discount = min((float) $subtotal, $discount);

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
