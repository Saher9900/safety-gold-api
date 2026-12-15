<?php

use App\Enums\UserRole;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('public contact settings use configured defaults until an admin changes them', function (): void {
    $this->getJson('/api/v1/contact-settings')
        ->assertOk()
        ->assertJsonPath('data.quote_email', config('contact.quote_email'))
        ->assertJsonPath('data.whatsapp_phone', config('contact.whatsapp_phone'));

    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);
    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/admin/contact-settings', [
        'quote_email' => 'quotes@example.com',
        'whatsapp_phone' => '+201234567890',
    ])
        ->assertOk()
        ->assertJsonPath('data.quote_email', 'quotes@example.com')
        ->assertJsonPath('data.whatsapp_phone', '+201234567890');

    $this->assertDatabaseHas('site_settings', [
        'key' => 'quote_email',
        'value' => 'quotes@example.com',
    ]);

    $this->getJson('/api/v1/contact-settings')
        ->assertOk()
        ->assertJsonPath('data.quote_email', 'quotes@example.com')
        ->assertJsonPath('data.whatsapp_phone', '+201234567890');
});

test('only admins may edit contact settings and values are validated', function (): void {
    $this->putJson('/api/v1/admin/contact-settings', [
        'quote_email' => 'not-an-email',
        'whatsapp_phone' => 'abc',
    ])
        ->assertUnauthorized();

    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);
    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/admin/contact-settings', [
        'quote_email' => 'not-an-email',
        'whatsapp_phone' => 'abc',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['quote_email', 'whatsapp_phone']);

    $this->assertSame(0, SiteSetting::query()->count());
});
