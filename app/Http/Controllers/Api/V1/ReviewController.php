<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class ReviewController extends Controller
{
    public function index(Request $request, string $slug): JsonResponse
    {
        $locale = (string) $request->attributes->get('api.locale', 'en');

        $product = Product::query()
            ->where('is_active', true)
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', $locale)
                ->where('slug', $slug))
            ->firstOrFail();

        $reviews = $product->reviews()
            ->where('is_approved', true)
            ->with('user')
            ->latest('id')
            ->paginate(15)
            ->through(fn (ProductReview $review) => [
                'id' => (int) $review->getKey(),
                'rating' => $review->rating,
                'title' => $review->title,
                'body' => $review->body,
                'is_verified_purchase' => $review->is_verified_purchase,
                'is_owner' => $request->user()?->getKey() === $review->user_id,
                'author' => $review->user->name,
                'created_at' => $review->created_at?->toISOString(),
            ]);

        $summary = $product->reviews()
            ->where('is_approved', true)
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as average_rating')
            ->first();

        return response()->json([
            'data' => $reviews->items(),
            'summary' => [
                'review_count' => (int) ($summary->review_count ?? 0),
                'average_rating' => $summary->average_rating === null
                    ? null
                    : round((float) $summary->average_rating, 1),
            ],
            'links' => $reviews->linkCollection(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
            ],
        ]);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['sometimes', 'nullable', 'string', 'max:150'],
            'body' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ])->validate();

        if (! $product->is_active) {
            return response()->json(['message' => 'The selected product is unavailable.'], 404);
        }

        $existing = $request->user()->reviews()
            ->where('product_id', $product->getKey())
            ->exists();

        if ($existing) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'product_id' => 'You have already reviewed this product.',
            ]);
        }

        $verifiedPurchase = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->where('orders.user_id', $request->user()->getKey())
            ->where('product_variants.product_id', $product->getKey())
            ->exists();

        $review = $request->user()->reviews()->create([
            'product_id' => $product->getKey(),
            'rating' => (int) $validated['rating'],
            'title' => $validated['title'] ?? null,
            'body' => $validated['body'] ?? null,
            'is_verified_purchase' => $verifiedPurchase,
            'is_approved' => true,
        ]);

        return response()->json(['data' => $this->payload($review)], 201);
    }

    public function update(Request $request, ProductReview $review): JsonResponse
    {
        if ((int) $review->user_id !== (int) $request->user()->getKey()) {
            abort(404);
        }

        $validated = Validator::make($request->all(), [
            'rating' => ['sometimes', 'integer', 'between:1,5'],
            'title' => ['sometimes', 'nullable', 'string', 'max:150'],
            'body' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ])->validate();

        $review->update($validated);

        return response()->json(['data' => $this->payload($review->fresh())]);
    }

    public function destroy(Request $request, ProductReview $review): JsonResponse
    {
        if ((int) $review->user_id !== (int) $request->user()->getKey()) {
            abort(404);
        }

        $review->delete();

        return response()->json(['message' => 'Review deleted.']);
    }

    private function payload(ProductReview $review): array
    {
        return [
            'id' => (int) $review->getKey(),
            'rating' => $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'is_verified_purchase' => $review->is_verified_purchase,
            'is_approved' => $review->is_approved,
        ];
    }
}
