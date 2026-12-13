<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $variantId = $this->route('variant') instanceof \App\Models\ProductVariant
            ? $this->route('variant')->getKey()
            : null;

        return [
            'sku' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('product_variants', 'sku')->ignore($variantId),
            ],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'prices' => ['sometimes', 'array'],
            'prices.*.currency' => ['required_with:prices', 'string', Rule::in(['EGP', 'USD'])],
            'prices.*.amount' => ['required_with:prices', 'numeric', 'min:0'],
        ];
    }
}
