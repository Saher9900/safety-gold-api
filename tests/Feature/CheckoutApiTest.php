<?php

use App\Models\Address;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\VariantPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('customer can create update delete and isolate addresses', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $otherUser = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/addresses', [
        'label' => 'Home',
        'recipient_name' => 'Mohamed',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'Nasr City',
        'street' => 'Street 10',
        'building' => '12',
        'postal_code' => '11765',
        'is_default' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('data.label', 'Home')
        ->assertJsonPath('data.is_default', true);

    $addressId = $this->getJson('/api/v1/addresses')
        ->assertOk()
        ->json('data.0.id');

    $this->putJson('/api/v1/addresses/'.$addressId, [
        'label' => 'Work',
        'recipient_name' => 'Mohamed',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'New Cairo',
        'street' => 'Business Street',
        'is_default' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.label', 'Work')
        ->assertJsonPath('data.is_default', false);

    Sanctum::actingAs($otherUser);
    $this->deleteJson('/api/v1/addresses/'.$addressId)
        ->assertNotFound();
});

test('default address replaces previous default and checkout creates an order', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($user);

    $firstAddress = Address::query()->create([
        'user_id' => $user->id,
        'label' => 'Home',
        'recipient_name' => 'Mohamed',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'Nasr City',
        'street' => 'Street 10',
        'is_default' => true,
    ]);

    $this->postJson('/api/v1/addresses', [
        'label' => 'Work',
        'recipient_name' => 'Mohamed',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'New Cairo',
        'street' => 'Business Street',
        'is_default' => true,
    ])
        ->assertCreated();

    expect($firstAddress->fresh()->is_default)->toBeFalse();

    $addressId = $this->getJson('/api/v1/addresses')
        ->assertOk()
        ->json('data.0.id');

    $product = Product::factory()->create();
    ProductTranslation::factory()->for($product)->create([
        'locale' => 'en',
        'name' => 'Safety Helmet',
        'slug' => 'safety-helmet',
    ]);
    $variant = ProductVariant::factory()->for($product)->create([
        'sku' => 'HELMET-01',
        'stock_quantity' => 5,
    ]);
    VariantPrice::factory()->for($variant, 'variant')->create([
        'currency' => 'EGP',
        'amount' => '500.00',
    ]);

    $this->postJson('/api/v1/cart/items?locale=en&currency=EGP', [
        'product_variant_id' => $variant->id,
        'quantity' => 2,
    ])
        ->assertOk();

    $this->postJson('/api/v1/checkout?locale=en&currency=EGP', [
        'address_id' => $addressId,
        'payment_method' => 'cash_on_delivery',
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.currency', 'EGP')
        ->assertJsonPath('data.subtotal', '1000.00')
        ->assertJsonPath('data.total', '1000.00')
        ->assertJsonPath('data.items.0.quantity', 2)
        ->assertJsonPath('data.items.0.line_total', '1000.00');

    expect($variant->fresh()->stock_quantity)->toBe(3);

    $this->getJson('/api/v1/cart?locale=en&currency=EGP')
        ->assertOk()
        ->assertJsonPath('item_count', 0);

    $orderId = $this->getJson('/api/v1/orders')
        ->assertOk()
        ->json('data.0.id');

    $this->getJson('/api/v1/orders/'.$orderId)
        ->assertOk()
        ->assertJsonPath('data.payment_method', 'cash_on_delivery');
});

test('checkout rejects empty carts and unavailable addresses', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $otherUser = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($user);

    $otherAddress = Address::query()->create([
        'user_id' => $otherUser->id,
        'label' => 'Other',
        'recipient_name' => 'Another',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'Maadi',
        'street' => 'Street',
    ]);

    $this->postJson('/api/v1/checkout', [
        'address_id' => $otherAddress->id,
        'payment_method' => 'cash_on_delivery',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('address_id');

    $ownAddress = Address::query()->create([
        'user_id' => $user->id,
        'label' => 'Home',
        'recipient_name' => 'Mohamed',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'Nasr City',
        'street' => 'Street',
    ]);

    $this->postJson('/api/v1/checkout', [
        'address_id' => $ownAddress->id,
        'payment_method' => 'cash_on_delivery',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('cart');
});
