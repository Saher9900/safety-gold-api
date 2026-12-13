<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'type' => ['required', 'string', Rule::in(['percentage', 'fixed'])],
            'currency' => ['sometimes', 'nullable', 'string', Rule::in(['EGP', 'USD'])],
            'value' => ['required', 'numeric', 'min:0.01'],
            'minimum_subtotal' => ['sometimes', 'numeric', 'min:0'],
            'usage_limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (
                $this->input('type') === 'percentage'
                && (float) $this->input('value') > 100
            ) {
                $validator->errors()->add('value', 'Percentage coupon values cannot exceed 100.');
            }
        });
    }
}
