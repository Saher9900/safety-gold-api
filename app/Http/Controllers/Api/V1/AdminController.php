<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class AdminController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json([
            'data' => [
                'users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'categories' => Category::query()->count(),
                'products' => Product::query()->count(),
                'active_products' => Product::query()->where('is_active', true)->count(),
                'orders' => Order::query()->count(),
                'pending_orders' => Order::query()->where('status', 'pending')->count(),
                'revenue' => (string) Order::query()
                    ->where('payment_status', 'paid')
                    ->sum('total'),
            ],
        ]);
    }

    public function orders(): JsonResponse
    {
        $orders = Order::query()
            ->with(['items', 'user'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'data' => $orders->getCollection()->map(fn (Order $order) => [
                'id' => (int) $order->getKey(),
                'number' => $order->number,
                'customer' => [
                    'id' => (int) $order->user_id,
                    'name' => $order->user->name,
                    'email' => $order->user->email,
                ],
                'status' => $order->status,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'currency' => $order->currency,
                'total' => $order->total,
                'created_at' => $order->created_at?->toISOString(),
            ]),
            'links' => $orders->linkCollection(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'status' => ['required', 'string', 'in:pending,processing,shipped,delivered,cancelled'],
        ])->validate();

        DB::transaction(function () use ($order, $validated): void {
            $previousStatus = $order->status;
            $order->update(['status' => $validated['status']]);

            if (
                $validated['status'] === 'cancelled'
                && $previousStatus !== 'cancelled'
            ) {
                foreach ($order->items()->with('variant')->get() as $item) {
                    if ($item->variant !== null) {
                        $item->variant->increment('stock_quantity', (int) $item->quantity);
                    }
                }
            }

            if (
                $previousStatus === 'cancelled'
                && $validated['status'] !== 'cancelled'
            ) {
                foreach ($order->items()->with('variant')->get() as $item) {
                    if (
                        $item->variant !== null
                        && $item->variant->stock_quantity < (int) $item->quantity
                    ) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'status' => 'One or more variants have insufficient stock to reopen this order.',
                        ]);
                    }
                }

                foreach ($order->items()->with('variant')->get() as $item) {
                    if ($item->variant !== null) {
                        $item->variant->decrement('stock_quantity', (int) $item->quantity);
                    }
                }
            }
        });

        return response()->json([
            'data' => [
                'id' => (int) $order->getKey(),
                'status' => $order->status,
            ],
        ]);
    }

    public function updatePaymentStatus(Request $request, Order $order): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'payment_status' => ['required', 'string', 'in:pending,paid,failed,refunded'],
        ])->validate();

        $order->update(['payment_status' => $validated['payment_status']]);

        return response()->json([
            'data' => [
                'id' => (int) $order->getKey(),
                'payment_status' => $order->payment_status,
            ],
        ]);
    }

    public function users(): JsonResponse
    {
        $users = User::query()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'data' => $users->getCollection()->map(fn (User $user) => [
                'id' => (int) $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ]),
            'links' => $users->linkCollection(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function updateUserStatus(Request $request, User $user): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'is_active' => ['required', 'boolean'],
        ])->validate();

        $user->forceFill([
            'is_active' => (bool) $validated['is_active'],
        ])->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json([
            'data' => [
                'id' => (int) $user->getKey(),
                'is_active' => $user->is_active,
            ],
        ]);
    }

    public function coupons(): JsonResponse
    {
        $coupons = Coupon::query()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'data' => $coupons->getCollection(),
            'links' => $coupons->linkCollection(),
            'meta' => [
                'current_page' => $coupons->currentPage(),
                'last_page' => $coupons->lastPage(),
                'per_page' => $coupons->perPage(),
                'total' => $coupons->total(),
            ],
        ]);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'type' => ['required', 'string', 'in:percentage,fixed'],
            'currency' => ['sometimes', 'nullable', 'string', 'in:EGP,USD'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'minimum_subtotal' => ['sometimes', 'numeric', 'min:0'],
            'usage_limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        if (
            $validated['type'] === 'percentage'
            && (float) $validated['value'] > 100
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'value' => 'Percentage coupon values cannot exceed 100.',
            ]);
        }

        $coupon = Coupon::query()->create([
            'code' => Str::upper(trim($validated['code'])),
            'type' => $validated['type'],
            'currency' => $validated['currency'] ?? null,
            'value' => $validated['value'],
            'minimum_subtotal' => $validated['minimum_subtotal'] ?? 0,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'used_count' => 0,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json(['data' => $coupon], 201);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'folder' => ['sometimes', 'string', 'regex:/^[a-zA-Z0-9_-]+$/', 'max:50'],
        ], [
            'image.image' => 'The uploaded file must be an image.',
        ])->validate();

        $folder = $validated['folder'] ?? 'products';
        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
        $path = $request->file('image')->store($folder, $disk);

        return response()->json([
            'data' => [
                'storage_path' => $path,
                'url' => $disk === 'public'
                    ? asset('storage/'.$path)
                    : \Illuminate\Support\Facades\Storage::disk($disk)->url($path),
            ],
        ], 201);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'name' => ['required', 'string', 'max:255'],
            'locale' => ['sometimes', 'string', 'in:en,ar'],
            'description' => ['sometimes', 'nullable', 'string'],
        ], [
            'parent_id.exists' => 'The selected parent category does not exist.',
        ])->validate();

        $locale = $validated['locale'] ?? 'en';

        $category = DB::transaction(function () use ($validated, $locale): Category {
            $category = Category::query()->create([
                'parent_id' => $validated['parent_id'] ?? null,
                'image_path' => $validated['image_path'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'sort_order' => $validated['sort_order'] ?? 0,
            ]);

            CategoryTranslation::query()->create([
                'category_id' => $category->getKey(),
                'locale' => $locale,
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
                'description' => $validated['description'] ?? null,
            ]);

            return $category;
        });

        return response()->json(['data' => $category->load('translations')], 201);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['sometimes', 'nullable', 'integer', 'exists:brands,id'],
            'country_of_origin' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'name' => ['required', 'string', 'max:255'],
            'locale' => ['sometimes', 'string', 'in:en,ar'],
            'description' => ['sometimes', 'nullable', 'string'],
        ], [
            'category_id.exists' => 'The selected category does not exist.',
            'brand_id.exists' => 'The selected brand does not exist.',
        ])->validate();

        $locale = $validated['locale'] ?? 'en';

        $product = DB::transaction(function () use ($validated, $locale): Product {
            $product = Product::query()->create([
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'] ?? null,
                'country_of_origin' => $validated['country_of_origin'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            ProductTranslation::query()->create([
                'product_id' => $product->getKey(),
                'locale' => $locale,
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
                'description' => $validated['description'] ?? null,
            ]);

            return $product;
        });

        return response()->json(['data' => $product->load('translations')], 201);
    }
}
