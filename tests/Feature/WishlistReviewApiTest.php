<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('customer can add list and remove wishlist products', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $product = Product::factory()->create();
    ProductTranslation::factory()->for($product)->create([
        'locale' => 'en',
        'name' => 'Safety Helmet',
        'slug' => 'safety-helmet',
    ]);
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/wishlist', [
        'product_id' => $product->id,
    ])
        ->assertCreated()
        ->assertJsonPath('data.in_wishlist', true);

    $this->getJson('/api/v1/wishlist?locale=en')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.product_id', $product->id)
        ->assertJsonPath('data.0.slug', 'safety-helmet');

    $this->deleteJson('/api/v1/wishlist/'.$product->id)
        ->assertOk()
        ->assertJsonPath('data.in_wishlist', false);

    $this->getJson('/api/v1/wishlist')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('customer can review a product once and verified purchase is detected', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->for($product)->create();
    ProductTranslation::factory()->for($product)->create([
        'locale' => 'en',
        'name' => 'Safety Helmet',
        'slug' => 'safety-helmet',
    ]);

    $order = Order::query()->create([
        'user_id' => $user->id,
        'number' => 'ORD-TEST',
        'status' => 'delivered',
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'paid',
        'currency' => 'EGP',
        'subtotal' => '500.00',
        'shipping_total' => '0.00',
        'total' => '500.00',
        'recipient_name' => 'Mohamed',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'Nasr',
        'street' => 'Street',
    ]);
    OrderItem::query()->create([
        'order_id' => $order->id,
        'product_variant_id' => $variant->id,
        'sku' => $variant->sku,
        'product_name' => 'Safety Helmet',
        'quantity' => 1,
        'unit_price' => '500.00',
        'line_total' => '500.00',
    ]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/products/'.$product->id.'/reviews', [
        'rating' => 5,
        'title' => 'Excellent',
        'body' => 'Very solid helmet.',
    ])
        ->assertCreated()
        ->assertJsonPath('data.rating', 5)
        ->assertJsonPath('data.is_verified_purchase', true);

    $this->postJson('/api/v1/products/'.$product->id.'/reviews', [
        'rating' => 4,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('product_id');

    $this->getJson('/api/v1/products/safety-helmet/reviews')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rating', 5)
        ->assertJsonPath('summary.review_count', 1)
        ->assertJsonPath('summary.average_rating', 5);
});

test('customer cannot update or delete another customer review', function (): void {
    $owner = User::factory()->create(['is_active' => true]);
    $other = User::factory()->create(['is_active' => true]);
    $product = Product::factory()->create();

    $review = $owner->reviews()->create([
        'product_id' => $product->id,
        'rating' => 4,
        'title' => 'Good',
        'is_verified_purchase' => false,
        'is_approved' => true,
    ]);

    Sanctum::actingAs($other);
    $this->putJson('/api/v1/reviews/'.$review->id, [
        'rating' => 2,
    ])
        ->assertNotFound();

    $this->deleteJson('/api/v1/reviews/'.$review->id)
        ->assertNotFound();
});
