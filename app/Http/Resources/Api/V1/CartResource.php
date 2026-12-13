<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Cart */
class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');
        $currency = (string) $request->attributes->get('api.currency', 'EGP');
        $items = $this->relationLoaded('items') ? $this->items : collect();
        $total = '0.00';
        $itemCount = 0;

        $formattedItems = $items->map(function (CartItem $item) use ($locale, $currency, &$total, &$itemCount): array {
            $variant = $item->variant;
            $product = $variant->product;
            $translation = $product->translations
                ->first(fn ($itemTranslation) => $itemTranslation->locale === $locale);
            $price = $variant->prices
                ->first(fn ($variantPrice) => $variantPrice->currency === $currency);
            $amount = $price?->amount ?? '0.00';
            $lineTotal = number_format((float) $amount * $item->quantity, 2, '.', '');
            $total = number_format((float) $total + (float) $lineTotal, 2, '.', '');
            $itemCount += (int) $item->quantity;

            return [
                'id' => (int) $item->getKey(),
                'product_variant_id' => (int) $variant->getKey(),
                'quantity' => (int) $item->quantity,
                'sku' => $variant->sku,
                'name' => $translation?->name,
                'unit_price' => $amount,
                'line_total' => $lineTotal,
                'currency' => $currency,
            ];
        })->values()->all();

        return [
            'id' => (int) $this->resource->getKey(),
            'currency' => $currency,
            'item_count' => $itemCount,
            'items' => $formattedItems,
            'total' => $total,
        ];
    }
}
