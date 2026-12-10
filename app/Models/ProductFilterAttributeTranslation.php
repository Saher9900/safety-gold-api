<?php

namespace App\Models;

use Database\Factories\ProductFilterAttributeTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_filter_attribute_id', 'locale', 'label'])]
class ProductFilterAttributeTranslation extends Model
{
    /** @use HasFactory<ProductFilterAttributeTranslationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ProductFilterAttribute, $this>
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductFilterAttribute::class, 'product_filter_attribute_id');
    }
}
