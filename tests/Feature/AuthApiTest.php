<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

test('customer registration returns a bearer token and never accepts a requested role', function (): void {
    $this->travelTo(now());
    $expectedExpiry = now()->addDays(30)->startOfSecond()->toISOString();

    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'New Customer',
        'email' => '  CUSTOMER@EXAMPLE.COM ',
        'password' => 'safe-password',
        'password_confirmation' => 'safe-password',
        'device_name' => 'storefront',
        'role' => 'owner',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.email', 'customer@example.com')
        ->assertJsonPath('data.role', 'customer')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('expires_at', $expectedExpiry)
        ->assertJsonMissingPath('data.password');

    $user = User::query()->where('email', 'customer@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Customer)
        ->and($user->tokens()->firstOrFail()->name)->toBe('storefront')
        ->and($user->tokens()->firstOrFail()->expires_at->toISOString())->toBe($expectedExpiry);
});

test('customers can login and retrieve their authenticated account', function (): void {
    $user = User::factory()->create([
        'name' => 'Existing Customer',
        'email' => 'customer@example.com',
        'password' => 'password',
        'role' => UserRole::Customer,
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => ' CUSTOMER@EXAMPLE.COM ',
        'password' => 'password',
    ]);

    $login->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role', 'customer')
        ->assertJsonPath('token_type', 'Bearer');

    $token = $login->json('token');

    $this->withToken($token)
        ->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.email', 'customer@example.com');
});

test('logout revokes only the current bearer token', function (): void {
    $user = User::factory()->create();
    $firstToken = $user->createToken('web')->plainTextToken;
    $secondToken = $user->createToken('mobile')->plainTextToken;

    $this->withToken($firstToken)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => explode('|', $firstToken, 2)[0],
    ]);

    Auth::forgetGuards();
    $this->withToken($firstToken)
        ->getJson('/api/v1/user')
        ->assertUnauthorized();

    Auth::forgetGuards();
    $this->withToken($secondToken)
        ->getJson('/api/v1/user')
        ->assertOk();
});

test('expired bearer tokens are rejected', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('web', ['*'], now()->addDays(30))->plainTextToken;

    $this->travel(31)->days();

    $this->withToken($token)
        ->getJson('/api/v1/user')
        ->assertUnauthorized();
});

test('deactivated accounts have all existing bearer tokens revoked', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('web')->plainTextToken;
    $user->forceFill(['is_active' => false])->save();

    $this->withToken($token)
        ->getJson('/api/v1/user')
        ->assertForbidden()
        ->assertJsonPath('message', 'This account is inactive.');

    $this->assertDatabaseCount('personal_access_tokens', 0);

    $user->forceFill(['is_active' => true])->save();

    Auth::forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/user')
        ->assertUnauthorized();
});

test('invalid credentials and inactive accounts cannot authenticate', function (): void {
    User::factory()->create([
        'email' => 'customer@example.com',
        'password' => 'password',
    ]);
    User::factory()->create([
        'email' => 'inactive@example.com',
        'password' => 'password',
        'is_active' => false,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'customer@example.com',
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/auth/login', [
        'email' => 'inactive@example.com',
        'password' => 'password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('registration validates password confirmation and duplicate emails', function (): void {
    User::factory()->create([
        'email' => 'customer@example.com',
    ]);

    $this->postJson('/api/v1/auth/register', [
        'name' => 'New Customer',
        'email' => 'customer@example.com',
        'password' => 'safe-password',
        'password_confirmation' => 'different-password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});
