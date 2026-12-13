<?php

use App\Models\Address;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\VariantPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('coupon validation calculates percentage discount', function (): void {
    Coupon::query()->create([
        'code' => 'SAVE10',
        'type' => 'percentage',
        'currency' => 'EGP',
        'value' => '10',
        'minimum_subtotal' => '500',
        'is_active' => true,
    ]);

    $this->postJson('/api/v1/coupons/validate?currency=EGP', [
        'code' => 'save10',
        'subtotal' => 1000,
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'SAVE10')
        ->assertJsonPath('data.discount', '100.00');
});

test('checkout applies coupon and shipping totals atomically', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($user);

    $address = Address::query()->create([
        'user_id' => $user->id,
        'label' => 'Home',
        'recipient_name' => 'Mohamed',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'Nasr',
        'street' => 'Street',
    ]);
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->for($product)->create([
        'sku' => 'COUPON-1',
        'stock_quantity' => 5,
    ]);
    VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'EGP',
        'amount' => '500.00',
    ]);
    $coupon = Coupon::query()->create([
        'code' => 'SAVE100',
        'type' => 'fixed',
        'currency' => 'EGP',
        'value' => '100',
        'minimum_subtotal' => '500',
        'usage_limit' => 2,
        'used_count' => 0,
        'is_active' => true,
    ]);

    $this->postJson('/api/v1/cart/items?locale=en&currency=EGP', [
        'product_variant_id' => $variant->id,
        'quantity' => 2,
    ])
        ->assertOk();

    $this->postJson('/api/v1/checkout?locale=en&currency=EGP', [
        'address_id' => $address->id,
        'payment_method' => 'cash_on_delivery',
        'coupon_code' => 'save100',
    ])
        ->assertCreated()
        ->assertJsonPath('data.coupon_code', 'SAVE100')
        ->assertJsonPath('data.subtotal', '1000.00')
        ->assertJsonPath('data.discount_total', '100.00')
        ->assertJsonPath('data.shipping_total', '0.00')
        ->assertJsonPath('data.total', '900.00');

    expect($coupon->fresh()->used_count)->toBe(1);
});

test('authenticated coupon validation derives subtotal from the cart', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($user);

    Coupon::query()->create([
        'code' => 'CART10',
        'type' => 'percentage',
        'currency' => 'EGP',
        'value' => '10',
        'minimum_subtotal' => '500',
        'is_active' => true,
    ]);

    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->for($product)->create([
        'stock_quantity' => 10,
    ]);
    VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'EGP',
        'amount' => '500.00',
    ]);

    $this->postJson('/api/v1/cart/items?currency=EGP', [
        'product_variant_id' => $variant->id,
        'quantity' => 2,
    ])
        ->assertOk();

    $this->postJson('/api/v1/coupons/validate?currency=EGP', [
        'code' => 'CART10',
    ])
        ->assertOk()
        ->assertJsonPath('data.discount', '100.00');
});
