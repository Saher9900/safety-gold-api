<?php

use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\VariantPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('authenticated customer can create and mutate a cart', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);
    Sanctum::actingAs($user);

    $product = Product::factory()->create();
    ProductTranslation::factory()->for($product)->create([
        'locale' => 'en',
        'name' => 'Safety Helmet',
        'slug' => 'safety-helmet',
    ]);
    $variant = ProductVariant::factory()->for($product)->create([
        'sku' => 'HELMET-NAVY',
        'stock_quantity' => 10,
    ]);
    VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'EGP',
        'amount' => '500.00',
    ]);

    $this->getJson('/api/v1/cart?locale=en&currency=EGP')
        ->assertOk()
        ->assertJsonPath('currency', 'EGP')
        ->assertJsonPath('item_count', 0)
        ->assertJsonPath('total', '0.00');

    $this->postJson('/api/v1/cart/items?locale=en&currency=EGP', [
        'product_variant_id' => $variant->id,
        'quantity' => 2,
    ])
        ->assertOk()
        ->assertJsonPath('item_count', 2)
        ->assertJsonPath('items.0.sku', 'HELMET-NAVY')
        ->assertJsonPath('items.0.unit_price', '500.00')
        ->assertJsonPath('items.0.line_total', '1000.00')
        ->assertJsonPath('total', '1000.00');

    $itemId = $this->getJson('/api/v1/cart?locale=en&currency=EGP')
        ->assertOk()
        ->json('items.0.id');

    $this->putJson('/api/v1/cart/items/'.$itemId.'?locale=en&currency=EGP', [
        'quantity' => 3,
    ])
        ->assertOk()
        ->assertJsonPath('item_count', 3)
        ->assertJsonPath('total', '1500.00');

    $this->deleteJson('/api/v1/cart/items/'.$itemId.'?locale=en&currency=EGP')
        ->assertOk()
        ->assertJsonPath('message', 'Cart item removed.');

    $this->getJson('/api/v1/cart?locale=en&currency=EGP')
        ->assertOk()
        ->assertJsonPath('item_count', 0)
        ->assertJsonPath('total', '0.00');
});

test('cart enforces stock, availability, currency price, and item ownership', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);
    $otherUser = User::factory()->create([
        'is_active' => true,
    ]);
    Sanctum::actingAs($user);

    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->for($product)->create([
        'stock_quantity' => 2,
    ]);
    VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'EGP',
        'amount' => '25.00',
    ]);

    $this->postJson('/api/v1/cart/items?currency=EGP', [
        'product_variant_id' => $variant->id,
        'quantity' => 3,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('quantity');

    $this->postJson('/api/v1/cart/items?currency=USD', [
        'product_variant_id' => $variant->id,
        'quantity' => 1,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('product_variant_id');

    Sanctum::actingAs($otherUser);
    $this->postJson('/api/v1/cart/items?currency=EGP', [
        'product_variant_id' => $variant->id,
        'quantity' => 1,
    ])
        ->assertOk();

    Sanctum::actingAs($user);
    $this->getJson('/api/v1/cart?currency=EGP')
        ->assertOk()
        ->assertJsonPath('item_count', 0);
});
