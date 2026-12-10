<?php

use Illuminate\Support\Facades\App;

test('api routes are versioned and valid preferences reach authentication', function (): void {
    $previousLocale = App::getLocale();

    $this->getJson('/api/v1/user?locale=ar&currency=USD')
        ->assertUnauthorized();

    expect(App::getLocale())->toBe($previousLocale);

    $this->getJson('/api/user')
        ->assertNotFound();
});

test('api rejects unsupported locales using the standard json validation response', function (): void {
    $this->getJson('/api/v1/user?locale=fr')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('locale');
});

test('api rejects unsupported currencies using the standard json validation response', function (): void {
    $this->getJson('/api/v1/user?currency=CAD')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('currency');
});
