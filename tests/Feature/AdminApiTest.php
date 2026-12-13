<?php

use App\Enums\UserRole;
use App\Models\Order;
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
