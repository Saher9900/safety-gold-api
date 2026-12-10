<?php

namespace App\Models;

use Database\Factories\ProductFilterValueTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_filter_value_id', 'locale', 'label'])]
class ProductFilterValueTranslation extends Model
{
    /** @use HasFactory<ProductFilterValueTranslationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ProductFilterValue, $this>
     */
    public function filterValue(): BelongsTo
    {
        return $this->belongsTo(ProductFilterValue::class, 'product_filter_value_id');
    }
}
