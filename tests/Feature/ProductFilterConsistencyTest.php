<?php

use App\Actions\Catalog\ValidateProductFilters;
use App\Models\Category;
use App\Models\ProductFilterAttribute;
use App\Models\ProductFilterValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('filter attributes assigned to parent categories are valid for descendants', function (): void {
    $root = Category::factory()->create();
    $child = Category::factory()->for($root, 'parent')->create();
    $grandchild = Category::factory()->for($child, 'parent')->create();
    $attribute = ProductFilterAttribute::factory()->create();
    $value = ProductFilterValue::factory()
        ->for($attribute, 'attribute')
        ->create();

    $root->filterAttributes()->attach($attribute);

    app(ValidateProductFilters::class)->validateForCategory(
        $grandchild->id,
        [$value->id],
    );

    expect($grandchild->filterAttributes)->toBeEmpty()
        ->and($attribute->categories)->toHaveCount(1)
        ->and($attribute->categories->first()->is($root))->toBeTrue();
});

test('filter values are rejected when their attribute is not assigned to the category tree', function (): void {
    $allowedCategory = Category::factory()->create();
    $unrelatedCategory = Category::factory()->create();
    $attribute = ProductFilterAttribute::factory()->create();
    $value = ProductFilterValue::factory()
        ->for($attribute, 'attribute')
        ->create();

    $allowedCategory->filterAttributes()->attach($attribute);

    expect(fn () => app(ValidateProductFilters::class)->validateForCategory(
        $unrelatedCategory->id,
        [$value->id],
    ))->toThrow(ValidationException::class);
});

test('category changes are rejected when existing filter values would become invalid', function (): void {
    $originalCategory = Category::factory()->create();
    $newCategory = Category::factory()->create();
    $attribute = ProductFilterAttribute::factory()->create();
    $value = ProductFilterValue::factory()
        ->for($attribute, 'attribute')
        ->create();

    $originalCategory->filterAttributes()->attach($attribute);

    expect(fn () => app(ValidateProductFilters::class)->validateForCategory(
        $newCategory->id,
        [$value->id],
    ))->toThrow(ValidationException::class);
});

test('inactive filter attributes cannot be assigned to products', function (): void {
    $category = Category::factory()->create();
    $attribute = ProductFilterAttribute::factory()->create([
        'is_active' => false,
    ]);
    $value = ProductFilterValue::factory()
        ->for($attribute, 'attribute')
        ->create();

    $category->filterAttributes()->attach($attribute);

    expect(fn () => app(ValidateProductFilters::class)->validateForCategory(
        $category->id,
        [$value->id],
    ))->toThrow(ValidationException::class);
});
