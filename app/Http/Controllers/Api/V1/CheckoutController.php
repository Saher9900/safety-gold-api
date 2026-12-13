<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Notifications\OrderPlaced;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

final class CheckoutController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'address_id' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'string', 'in:cash_on_delivery,card,gateway'],
            'coupon_code' => ['sometimes', 'nullable', 'string', 'max:50'],
        ])->validate();

        $user = $request->user();
        $currency = (string) $request->attributes->get('api.currency', 'EGP');
        $locale = (string) $request->attributes->get('api.locale', 'en');

        $address = Address::query()
            ->whereKey((int) $validated['address_id'])
            ->where('user_id', $user->getKey())
            ->first();

        if ($address === null) {
            throw ValidationException::withMessages([
                'address_id' => 'The selected address is unavailable.',
            ]);
        }

        $order = DB::transaction(function () use ($user, $address, $validated, $currency, $locale): Order {
            $cart = $user->cart()->lockForUpdate()->first();

            if ($cart === null || $cart->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'cart' => 'The cart is empty.',
                ]);
            }

            $cartItems = $cart->items()
                ->with(['variant.product.translations', 'variant.prices'])
                ->get();

            $subtotal = '0.00';

            foreach ($cartItems as $cartItem) {
                $variant = ProductVariant::query()
                    ->lockForUpdate()
                    ->find($cartItem->product_variant_id);

                if (
                    $variant === null
                    || ! $variant->is_active
                    || ! $variant->product()->where('is_active', true)->exists()
                ) {
                    throw ValidationException::withMessages([
                        'cart' => 'One or more cart items are unavailable.',
                    ]);
                }

                if ((int) $cartItem->quantity > (int) $variant->stock_quantity) {
                    throw ValidationException::withMessages([
                        'cart' => 'One or more cart items exceed available stock.',
                    ]);
                }

                $price = $variant->prices()
                    ->where('currency', $currency)
                    ->first();

                if ($price === null) {
                    throw ValidationException::withMessages([
                        'cart' => 'One or more cart items have no price in '.$currency.'.',
                    ]);
                }

                $lineTotal = number_format(
                    (float) $price->amount * (int) $cartItem->quantity,
                    2,
                    '.',
                    '',
                );
                $subtotal = number_format((float) $subtotal + (float) $lineTotal, 2, '.', '');
            }

            $discountTotal = '0.00';
            $couponCode = null;
            $coupon = null;

            if (isset($validated['coupon_code']) && trim($validated['coupon_code']) !== '') {
                $coupon = Coupon::query()
                    ->where('code', Str::upper(trim($validated['coupon_code'])))
                    ->lockForUpdate()
                    ->first();

                $now = now();
                $invalidCoupon = $coupon === null
                    || ! $coupon->is_active
                    || ($coupon->currency !== null && $coupon->currency !== $currency)
                    || ($coupon->starts_at !== null && $coupon->starts_at->isAfter($now))
                    || ($coupon->expires_at !== null && $coupon->expires_at->isBefore($now))
                    || ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit)
                    || (float) $subtotal < (float) $coupon->minimum_subtotal;

                if ($invalidCoupon) {
                    throw ValidationException::withMessages([
                        'coupon_code' => 'The coupon is invalid or not available.',
                    ]);
                }

                $discountTotal = $coupon->type === 'percentage'
                    ? number_format((float) $subtotal * (float) $coupon->value / 100, 2, '.', '')
                    : number_format((float) $coupon->value, 2, '.', '');
                $discountTotal = number_format(
                    min((float) $subtotal, (float) $discountTotal),
                    2,
                    '.',
                    '',
                );
                $couponCode = $coupon->code;
            }

            $shippingSettings = config('api.shipping.'.$currency);
            $shippingTotal = (float) $subtotal >= (float) ($shippingSettings['free_threshold'] ?? 0)
                ? '0.00'
                : number_format((float) ($shippingSettings['fee'] ?? 0), 2, '.', '');
            $total = number_format(
                max(0, (float) $subtotal - (float) $discountTotal + (float) $shippingTotal),
                2,
                '.',
                '',
            );

            $order = Order::query()->create([
                'user_id' => $user->getKey(),
                'number' => 'ORD-'.Str::upper(Str::random(10)),
                'status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'pending',
                'currency' => $currency,
                'coupon_code' => $couponCode,
                'subtotal' => $subtotal,
                'shipping_total' => $shippingTotal,
                'discount_total' => $discountTotal,
                'total' => $total,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'country' => $address->country,
                'city' => $address->city,
                'district' => $address->district,
                'street' => $address->street,
                'building' => $address->building,
                'postal_code' => $address->postal_code,
                'notes' => $address->notes,
            ]);

            foreach ($cartItems as $cartItem) {
                $variant = $cartItem->variant;
                $price = $variant->prices
                    ->first(fn ($item) => $item->currency === $currency);
                $translation = $variant->product->translations
                    ->first(fn ($item) => $item->locale === $locale);
                $lineTotal = number_format(
                    (float) $price->amount * (int) $cartItem->quantity,
                    2,
                    '.',
                    '',
                );

                OrderItem::query()->create([
                    'order_id' => $order->getKey(),
                    'product_variant_id' => $variant->getKey(),
                    'sku' => $variant->sku,
                    'product_name' => $translation?->name ?? $variant->sku,
                    'quantity' => (int) $cartItem->quantity,
                    'unit_price' => $price->amount,
                    'line_total' => $lineTotal,
                ]);

                $variant->decrement('stock_quantity', (int) $cartItem->quantity);
            }

            if ($coupon !== null) {
                CouponUsage::query()->create([
                    'coupon_id' => $coupon->getKey(),
                    'user_id' => $user->getKey(),
                    'order_id' => $order->getKey(),
                ]);
                $coupon->increment('used_count');
            }

            $cart->items()->delete();

            return $order;
        });

        $order->load('items');

        Notification::send($user, new OrderPlaced($order));

        return response()->json(['data' => $this->orderPayload($order)], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with('items')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return response()->json([
            'data' => $orders->getCollection()->map(fn (Order $order) => $this->orderPayload($order))->values(),
            'links' => $orders->linkCollection(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        if ((int) $order->user_id !== (int) $request->user()->getKey()) {
            abort(404);
        }

        return response()->json(['data' => $this->orderPayload($order->load('items'))]);
    }

    private function orderPayload(Order $order): array
    {
        return [
            'id' => (int) $order->getKey(),
            'number' => $order->number,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'currency' => $order->currency,
            'coupon_code' => $order->coupon_code,
            'subtotal' => $order->subtotal,
            'shipping_total' => $order->shipping_total,
            'discount_total' => $order->discount_total,
            'total' => $order->total,
            'shipping_address' => [
                'recipient_name' => $order->recipient_name,
                'phone' => $order->phone,
                'country' => $order->country,
                'city' => $order->city,
                'district' => $order->district,
                'street' => $order->street,
                'building' => $order->building,
                'postal_code' => $order->postal_code,
                'notes' => $order->notes,
            ],
            'items' => $order->relationLoaded('items')
                ? $order->items->map(fn (OrderItem $item) => [
                    'id' => (int) $item->getKey(),
                    'product_variant_id' => $item->product_variant_id,
                    'sku' => $item->sku,
                    'product_name' => $item->product_name,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                ])->values()->all()
                : [],
        ];
    }
}
