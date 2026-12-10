<?php

namespace App\Actions\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class ValidateProductFilters
{
    /**
     * @param  list<int|string>  $filterValueIds
     */
    public function validateForCategory(int $categoryId, array $filterValueIds): void
    {
        $normalizedValueIds = [];

        foreach ($filterValueIds as $filterValueId) {
            $validatedId = filter_var($filterValueId, FILTER_VALIDATE_INT);

            if ($validatedId === false || $validatedId < 1) {
                throw ValidationException::withMessages([
                    'filter_values' => 'Every selected filter value must have a valid ID.',
                ]);
            }

            $normalizedValueIds[] = $validatedId;
        }

        $normalizedValueIds = array_values(array_unique($normalizedValueIds));

        if ($normalizedValueIds === []) {
            return;
        }

        $categoryIds = DB::select(
            <<<'SQL'
                WITH RECURSIVE category_ancestors AS (
                    SELECT id, parent_id
                    FROM categories
                    WHERE id = ?

                    UNION

                    SELECT categories.id, categories.parent_id
                    FROM categories
                    INNER JOIN category_ancestors
                        ON categories.id = category_ancestors.parent_id
                )
                SELECT id
                FROM category_ancestors
                SQL,
            [$categoryId],
        );

        if ($categoryIds === []) {
            throw ValidationException::withMessages([
                'category_id' => 'The selected product category does not exist.',
            ]);
        }

        $ancestorIds = array_map(
            static fn (object $category): int => (int) $category->id,
            $categoryIds,
        );

        $allowedAttributeIds = DB::table('category_product_filter_attribute')
            ->join(
                'product_filter_attributes',
                'product_filter_attributes.id',
                '=',
                'category_product_filter_attribute.product_filter_attribute_id',
            )
            ->whereIn('category_id', $ancestorIds)
            ->where('product_filter_attributes.is_active', true)
            ->pluck('product_filter_attribute_id')
            ->map(static fn (int|string $id): int => (int) $id)
            ->mapWithKeys(static fn (int $id): array => [$id => true])
            ->all();

        $selectedValues = DB::table('product_filter_values')
            ->whereIn('id', $normalizedValueIds)
            ->get(['id', 'product_filter_attribute_id']);

        $hasMissingValues = $selectedValues->count() !== \count($normalizedValueIds);
        $hasUnassignedAttributes = $selectedValues->contains(
            static fn (stdClass $value): bool => ! isset(
                $allowedAttributeIds[(int) $value->product_filter_attribute_id],
            ),
        );

        if ($hasMissingValues || $hasUnassignedAttributes) {
            throw ValidationException::withMessages([
                'filter_values' => 'One or more selected filter values are not configured for this product category or its parent categories.',
            ]);
        }
    }
}
