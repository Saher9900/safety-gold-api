<?php

namespace App\Models;

use Database\Factories\ProductFilterAttributeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'is_active', 'sort_order'])]
class ProductFilterAttribute extends Model
{
    /** @use HasFactory<ProductFilterAttributeFactory> */
    use HasFactory;

    /**
     * @return HasMany<ProductFilterAttributeTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ProductFilterAttributeTranslation::class);
    }

    /**
     * @return HasMany<ProductFilterValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(ProductFilterValue::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            Category::class,
            'category_product_filter_attribute',
        );
    }
}
