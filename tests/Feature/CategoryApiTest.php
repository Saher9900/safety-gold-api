<?php

use App\Models\Category;
use App\Models\CategoryTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('category index returns active localized root categories and nested children', function (): void {
    $root = Category::factory()->create([
        'image_path' => 'categories/head.jpg',
        'sort_order' => 2,
    ]);
    $child = Category::factory()->for($root, 'parent')->create(['sort_order' => 1]);
    $grandchild = Category::factory()->for($child, 'parent')->create(['sort_order' => 0]);
    Category::factory()->create(['is_active' => false]);

    CategoryTranslation::factory()->for($root)->create([
        'locale' => 'en',
        'name' => 'Head Protection',
        'slug' => 'head-protection',
    ]);
    CategoryTranslation::factory()->for($root)->create([
        'locale' => 'ar',
        'name' => 'حماية الرأس',
        'slug' => 'head-protection-ar',
    ]);
    CategoryTranslation::factory()->for($child)->create([
        'locale' => 'en',
        'name' => 'Helmets',
        'slug' => 'helmets',
    ]);
    CategoryTranslation::factory()->for($grandchild)->create([
        'locale' => 'en',
        'name' => 'Hard Hats',
        'slug' => 'hard-hats',
    ]);

    $this->getJson('/api/v1/categories?locale=en')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Head Protection')
        ->assertJsonPath('data.0.slug', 'head-protection')
        ->assertJsonPath('data.0.image_url', asset('storage/categories/head.jpg'))
        ->assertJsonPath('data.0.children.0.name', 'Helmets')
        ->assertJsonPath('data.0.children.0.children.0.name', 'Hard Hats');

    $this->getJson('/api/v1/categories?locale=ar')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'حماية الرأس')
        ->assertJsonPath('data.0.slug', 'head-protection-ar');
});

test('category show finds a category by localized slug and rejects missing slugs', function (): void {
    $category = Category::factory()->create();
    CategoryTranslation::factory()->for($category)->create([
        'locale' => 'en',
        'name' => 'Eye Protection',
        'slug' => 'eye-protection',
    ]);

    $this->getJson('/api/v1/categories/eye-protection?locale=en')
        ->assertOk()
        ->assertJsonPath('data.id', $category->id)
        ->assertJsonPath('data.name', 'Eye Protection');

    $this->getJson('/api/v1/categories/missing?locale=en')
        ->assertNotFound();
});
