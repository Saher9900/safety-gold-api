<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateOrderStatusRequest;
use App\Http\Requests\Api\V1\Admin\UpdatePaymentStatusRequest;
use App\Http\Resources\Api\V1\Admin\AdminOrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        $orders = Order::query()
            ->with(['items', 'user'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return AdminOrderResource::collection($orders)->response();
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($order, $validated): void {
            $previousStatus = $order->status;
            $order->update(['status' => $validated['status']]);

            if ($validated['status'] === 'cancelled' && $previousStatus !== 'cancelled') {
                foreach ($order->items()->with('variant')->get() as $item) {
                    $item->variant?->increment('stock_quantity', (int) $item->quantity);
                }
            }

            if ($previousStatus === 'cancelled' && $validated['status'] !== 'cancelled') {
                foreach ($order->items()->with('variant')->get() as $item) {
                    if (
                        $item->variant !== null
                        && $item->variant->stock_quantity < (int) $item->quantity
                    ) {
                        throw ValidationException::withMessages([
                            'status' => 'One or more variants have insufficient stock to reopen this order.',
                        ]);
                    }
                }

                foreach ($order->items()->with('variant')->get() as $item) {
                    $item->variant?->decrement('stock_quantity', (int) $item->quantity);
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

    public function updatePaymentStatus(UpdatePaymentStatusRequest $request, Order $order): JsonResponse
    {
        $order->update($request->validated());

        return response()->json([
            'data' => [
                'id' => (int) $order->getKey(),
                'payment_status' => $order->payment_status,
            ],
        ]);
    }
}
