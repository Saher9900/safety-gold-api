<?php

use App\Models\Category;
use App\Models\CategoryTranslation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('categories support nested parents and localized translations', function (): void {
    $root = Category::factory()->create();
    $child = Category::factory()->for($root, 'parent')->create();
    $grandchild = Category::factory()->for($child, 'parent')->create();

    $englishTranslation = CategoryTranslation::factory()
        ->for($root)
        ->create([
            'locale' => 'en',
            'name' => 'Head Protection',
            'slug' => 'head-protection',
        ]);
    $arabicTranslation = CategoryTranslation::factory()
        ->for($root)
        ->create([
            'locale' => 'ar',
            'name' => 'Arabic Category Name',
            'slug' => 'head-protection-ar',
        ]);

    expect($grandchild->parent->is($child))->toBeTrue()
        ->and($child->parent->is($root))->toBeTrue()
        ->and($root->children)->toHaveCount(1)
        ->and($root->translations)->toHaveCount(2)
        ->and($englishTranslation->category->is($root))->toBeTrue()
        ->and($arabicTranslation->locale)->toBe('ar');
});

test('category slugs are unique within each locale', function (): void {
    $category = Category::factory()->create();

    CategoryTranslation::factory()->for($category)->create([
        'locale' => 'en',
        'slug' => 'head-protection',
    ]);

    expect(fn () => CategoryTranslation::factory()
        ->for(Category::factory())
        ->create([
            'locale' => 'en',
            'slug' => 'head-protection',
        ]))
        ->toThrow(QueryException::class);
});
