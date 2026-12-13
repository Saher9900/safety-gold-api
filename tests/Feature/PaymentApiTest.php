<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('customer can initiate a payment and webhook marks order paid', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($user);

    $order = Order::query()->create([
        'user_id' => $user->id,
        'number' => 'ORD-PAY-1',
        'status' => 'pending',
        'payment_method' => 'gateway',
        'payment_status' => 'pending',
        'currency' => 'EGP',
        'subtotal' => '500.00',
        'shipping_total' => '50.00',
        'discount_total' => '0.00',
        'total' => '550.00',
        'recipient_name' => 'Mohamed',
        'phone' => '01000000000',
        'country' => 'Egypt',
        'city' => 'Cairo',
        'district' => 'Nasr',
        'street' => 'Street',
    ]);

    $response = $this->postJson('/api/v1/orders/'.$order->id.'/payments', [
        'provider' => 'gateway',
    ])
        ->assertCreated();

    $reference = $response->json('data.reference');
    config(['services.payment.webhook_secret' => 'test-secret']);

    $payload = [
        'reference' => $reference,
        'status' => 'paid',
        'event_id' => 'evt-1',
    ];
    $signature = hash_hmac('sha256', json_encode($payload), 'test-secret');

    $this->withHeader('X-Payment-Signature', $signature)
        ->postJson('/api/v1/payments/webhook', $payload)
        ->assertOk()
        ->assertJsonPath('received', true);

    expect($order->fresh()->payment_status)->toBe('paid');
});

test('payment webhook rejects an invalid signature', function (): void {
    $this->postJson('/api/v1/payments/webhook', [
        'reference' => 'missing',
        'status' => 'paid',
    ])
        ->assertUnauthorized();
});
