<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PaymentController extends Controller
{
    public function initiate(Request $request, Order $order): JsonResponse
    {
        if ((int) $order->user_id !== (int) $request->user()->getKey()) {
            abort(404);
        }

        $validated = Validator::make($request->all(), [
            'provider' => ['required', 'string', 'in:manual,gateway'],
        ])->validate();

        if ($order->payment_status === 'paid') {
            throw ValidationException::withMessages([
                'order' => 'This order is already paid.',
            ]);
        }

        $reference = 'PAY-'.Str::upper(Str::random(20));

        $transaction = PaymentTransaction::query()->create([
            'order_id' => $order->getKey(),
            'provider' => $validated['provider'],
            'provider_reference' => $reference,
            'type' => 'payment',
            'status' => 'pending',
            'currency' => $order->currency,
            'amount' => $order->total,
            'payload' => [
                'checkout_url' => null,
            ],
        ]);

        return response()->json([
            'data' => [
                'transaction_id' => (int) $transaction->getKey(),
                'reference' => $transaction->provider_reference,
                'provider' => $transaction->provider,
                'status' => $transaction->status,
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
            ],
        ], 201);
    }

    public function webhook(Request $request): JsonResponse
    {
        $secret = (string) config('services.payment.webhook_secret');
        $signature = $request->header('X-Payment-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $validated = Validator::make($request->all(), [
            'reference' => ['required', 'string'],
            'status' => ['required', 'string', 'in:paid,failed,refunded'],
            'event_id' => ['sometimes', 'string'],
        ])->validate();

        DB::transaction(function () use ($validated, $request): void {
            $transaction = PaymentTransaction::query()
                ->where('provider_reference', $validated['reference'])
                ->lockForUpdate()
                ->first();

            if ($transaction === null) {
                throw ValidationException::withMessages([
                    'reference' => 'Payment transaction was not found.',
                ]);
            }

            $transaction->update([
                'status' => $validated['status'],
                'payload' => array_merge($transaction->payload ?? [], $request->all()),
            ]);

            $order = $transaction->order()->lockForUpdate()->firstOrFail();
            $order->update([
                'payment_status' => $validated['status'],
            ]);

            if ($validated['status'] === 'refunded') {
                $order->update(['status' => 'cancelled']);
            }
        });

        return response()->json(['received' => true]);
    }

    public function refund(Request $request, Order $order): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'amount' => ['sometimes', 'numeric', 'min:0.01', 'max:'.$order->total],
        ])->validate();

        $amount = number_format((float) ($validated['amount'] ?? $order->total), 2, '.', '');

        DB::transaction(function () use ($order, $amount): void {
            $payment = $order->payment_status;

            if ($payment !== 'paid') {
                throw ValidationException::withMessages([
                    'order' => 'Only paid orders can be refunded.',
                ]);
            }

            PaymentTransaction::query()->create([
                'order_id' => $order->getKey(),
                'provider' => 'admin',
                'provider_reference' => 'RFND-'.Str::upper(Str::random(20)),
                'type' => 'refund',
                'status' => 'refunded',
                'currency' => $order->currency,
                'amount' => $amount,
            ]);

            $order->update([
                'payment_status' => 'refunded',
                'status' => 'cancelled',
            ]);
        });

        return response()->json([
            'data' => [
                'order_id' => (int) $order->getKey(),
                'payment_status' => 'refunded',
                'status' => 'cancelled',
            ],
        ]);
    }
}
