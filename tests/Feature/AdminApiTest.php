<?php

use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('customer cannot access admin endpoints', function (): void {
    $customer = User::factory()->create([
        'role' => UserRole::Customer,
        'is_active' => true,
    ]);
    Sanctum::actingAs($customer);

    $this->getJson('/api/v1/admin/dashboard')
        ->assertForbidden();
});

test('admin can manage dashboard orders and users', function (): void {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);
    $customer = User::factory()->create([
        'role' => UserRole::Customer,
        'is_active' => true,
    ]);
    $order = Order::query()->create([
        'user_id' => $customer->id,
        'number' => 'ORD-ADMIN-1',
        'status' => 'pending',
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'pending',
        'currency' => 'EGP',
        'subtotal' => '500.00',
        'shipping_total' => '0.00',
        'total' => '500.00',
        'recipient_name' => 'Customer',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'Nasr',
        'street' => 'Street',
    ]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/dashboard')
        ->assertOk()
        ->assertJsonPath('data.orders', 1)
        ->assertJsonPath('data.pending_orders', 1);

    $this->patchJson('/api/v1/admin/orders/'.$order->id.'/status', [
        'status' => 'shipped',
    ])
        ->assertOk()
        ->assertJsonPath('data.status', 'shipped');

    $this->patchJson('/api/v1/admin/orders/'.$order->id.'/payment', [
        'payment_status' => 'paid',
    ])
        ->assertOk()
        ->assertJsonPath('data.payment_status', 'paid');

    $this->patchJson('/api/v1/admin/users/'.$customer->id.'/status', [
        'is_active' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->assertDatabaseHas('users', [
        'id' => $customer->id,
        'is_active' => false,
    ]);

    $this->postJson('/api/v1/admin/coupons', [
        'code' => 'SAVE20',
        'type' => 'percentage',
        'currency' => 'EGP',
        'value' => 20,
        'minimum_subtotal' => 100,
        'usage_limit' => 10,
        'is_active' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'SAVE20');
});

test('admin can create brands and product variants with currency prices', function (): void {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);
    Sanctum::actingAs($admin);

    $brandResponse = $this->postJson('/api/v1/admin/brands', [
        'name' => 'Safety Pro',
        'is_active' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Safety Pro')
        ->assertJsonPath('data.slug', 'safety-pro');

    $productResponse = $this->postJson('/api/v1/admin/products', [
        'category_id' => \App\Models\Category::factory()->create()->id,
        'brand_id' => $brandResponse->json('data.id'),
        'name' => 'Industrial Helmet',
        'locale' => 'en',
        'is_active' => true,
    ])
        ->assertCreated();

    $productId = $productResponse->json('data.id');

    $variantResponse = $this->postJson('/api/v1/admin/products/'.$productId.'/variants', [
        'sku' => 'HELMET-TEST-1',
        'stock_quantity' => 12,
        'is_active' => true,
        'prices' => [
            ['currency' => 'EGP', 'amount' => 500],
            ['currency' => 'USD', 'amount' => 10],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.sku', 'HELMET-TEST-1')
        ->assertJsonPath('data.stock_quantity', 12);

    $variantId = $variantResponse->json('data.id');

    $this->getJson('/api/v1/admin/products/'.$productId.'/variants')
        ->assertOk()
        ->assertJsonPath('data.0.sku', 'HELMET-TEST-1')
        ->assertJsonPath('data.0.prices.0.currency', 'EGP');

    $this->patchJson('/api/v1/admin/variants/'.$variantId, [
        'stock_quantity' => 20,
        'prices' => [
            ['currency' => 'EGP', 'amount' => 550],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.stock_quantity', 20);

    $this->deleteJson('/api/v1/admin/variants/'.$variantId)
        ->assertOk()
        ->assertJsonPath('message', 'Variant deleted.');
});

test('admin can attach and list product images', function (): void {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);
    Sanctum::actingAs($admin);

    $category = \App\Models\Category::factory()->create();
    $product = Product::factory()->for($category)->create();

    $this->postJson('/api/v1/admin/products/'.$product->id.'/images', [
        'storage_path' => 'products/helmet.png',
        'alt_text_en' => 'Safety helmet',
        'alt_text_ar' => 'خوذة سلامة',
        'sort_order' => 1,
    ])
        ->assertCreated()
        ->assertJsonPath('data.storage_path', 'products/helmet.png')
        ->assertJsonPath('data.alt_text_en', 'Safety helmet');

    $this->getJson('/api/v1/admin/products/'.$product->id.'/images')
        ->assertOk()
        ->assertJsonPath('data.0.storage_path', 'products/helmet.png');
});
