<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cart = $this->cartFor($request);

        $resource = new CartResource($cart->load([
            'items.variant.product.translations',
            'items.variant.prices',
        ]));

        return response()->json($resource->resolve($request), 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'product_variant_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $currency = (string) $request->attributes->get('api.currency', 'EGP');
        $locale = (string) $request->attributes->get('api.locale', 'en');

        $cart = $this->cartFor($request);

        DB::transaction(function () use ($cart, $validated, $currency, $locale): void {
            $variant = ProductVariant::query()
                ->with(['product', 'prices'])
                ->lockForUpdate()
                ->find($validated['product_variant_id']);

            if (
                $variant === null
                || ! $variant->is_active
                || ! $variant->product->is_active
            ) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'The selected product variant is unavailable.',
                ]);
            }

            $price = $variant->prices
                ->first(fn ($item) => $item->currency === $currency);

            if ($price === null) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'The selected product variant has no price in '.$currency.'.',
                ]);
            }

            $item = CartItem::query()
                ->where('cart_id', $cart->getKey())
                ->where('product_variant_id', $variant->getKey())
                ->lockForUpdate()
                ->first();

            $newQuantity = ($item?->quantity ?? 0) + (int) $validated['quantity'];

            if ($newQuantity > $variant->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'The requested quantity exceeds available stock.',
                ]);
            }

            if ($item === null) {
                CartItem::query()->create([
                    'cart_id' => $cart->getKey(),
                    'product_variant_id' => $variant->getKey(),
                    'quantity' => $newQuantity,
                ]);
            } else {
                $item->update(['quantity' => $newQuantity]);
            }
        });

        $resource = new CartResource($cart->fresh()->load([
            'items.variant.product.translations' => fn ($query) => $query->where('locale', $locale),
            'items.variant.prices',
        ]));

        return response()->json($resource->resolve($request), 200);
    }

    public function update(Request $request, CartItem $item): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $cart = $this->cartFor($request);

        if ((int) $item->cart_id !== (int) $cart->getKey()) {
            abort(404);
        }

        DB::transaction(function () use ($item, $validated): void {
            $variant = ProductVariant::query()
                ->lockForUpdate()
                ->findOrFail($item->product_variant_id);

            if (! $variant->is_active || ! $variant->product()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'quantity' => 'The selected product variant is unavailable.',
                ]);
            }

            if ((int) $validated['quantity'] > $variant->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'The requested quantity exceeds available stock.',
                ]);
            }

            $item->update(['quantity' => (int) $validated['quantity']]);
        });

        $locale = (string) $request->attributes->get('api.locale', 'en');

        $resource = new CartResource($cart->fresh()->load([
            'items.variant.product.translations' => fn ($query) => $query->where('locale', $locale),
            'items.variant.prices',
        ]));

        return response()->json($resource->resolve($request), 200);
    }

    public function destroy(Request $request, CartItem $item): JsonResponse
    {
        $cart = $this->cartFor($request);

        if ((int) $item->cart_id !== (int) $cart->getKey()) {
            abort(404);
        }

        $item->delete();

        return response()->json(['message' => 'Cart item removed.']);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->cartFor($request);
        $cart->items()->delete();

        return response()->json(['message' => 'Cart cleared.']);
    }

    private function cartFor(Request $request): Cart
    {
        $currency = (string) $request->attributes->get('api.currency', 'EGP');
        $user = $request->user();

        $cart = Cart::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            ['currency' => $currency],
        );

        if ($cart->currency !== $currency) {
            $cart->update(['currency' => $currency]);
        }

        return $cart;
    }
}
