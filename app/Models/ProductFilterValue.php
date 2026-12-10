<?php

namespace App\Models;

use Database\Factories\ProductFilterValueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_filter_attribute_id', 'value', 'sort_order'])]
class ProductFilterValue extends Model
{
    /** @use HasFactory<ProductFilterValueFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ProductFilterAttribute, $this>
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductFilterAttribute::class, 'product_filter_attribute_id');
    }

    /**
     * @return HasMany<ProductFilterValueTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ProductFilterValueTranslation::class);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_filter_value_product',
        );
    }
}
