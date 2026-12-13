<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class WishlistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');

        $products = $request->user()
            ->wishlist()
            ->with([
                'product.translations' => fn ($query) => $query->where('locale', $locale),
                'product.images' => fn ($query) => $query
                    ->whereNull('product_variant_id')
                    ->orderBy('sort_order'),
            ])
            ->latest('id')
            ->paginate(15)
            ->through(fn (Wishlist $item) => [
                'id' => (int) $item->getKey(),
                'product_id' => (int) $item->product_id,
                'name' => $item->product->translations->first()?->name,
                'slug' => $item->product->translations->first()?->slug,
                'image_path' => $item->product->images->first()?->storage_path,
            ]);

        return response()->json([
            'data' => $products->items(),
            'links' => $products->linkCollection(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'product_id' => ['required', 'integer', 'min:1'],
        ])->validate();

        $product = Product::query()
            ->where('is_active', true)
            ->find($validated['product_id']);

        if ($product === null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'product_id' => 'The selected product is unavailable.',
            ]);
        }

        $request->user()->wishlist()->firstOrCreate([
            'product_id' => $product->getKey(),
        ]);

        return response()->json([
            'data' => [
                'product_id' => (int) $product->getKey(),
                'in_wishlist' => true,
            ],
        ], 201);
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $request->user()->wishlist()
            ->where('product_id', $product->getKey())
            ->delete();

        return response()->json([
            'data' => [
                'product_id' => (int) $product->getKey(),
                'in_wishlist' => false,
            ],
        ]);
    }
}
