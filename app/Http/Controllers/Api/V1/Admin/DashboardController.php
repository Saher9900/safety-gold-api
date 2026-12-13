<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;

final class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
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
}
