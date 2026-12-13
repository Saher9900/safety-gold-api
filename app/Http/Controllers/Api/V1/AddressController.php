<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $addresses]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validated($request);

        $address = DB::transaction(function () use ($request, $validated): Address {
            if ($validated['is_default']) {
                $request->user()->addresses()->update(['is_default' => false]);
            }

            return $request->user()->addresses()->create($validated);
        });

        return response()->json(['data' => $address], 201);
    }

    public function update(Request $request, Address $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);
        $validated = $this->validated($request);

        DB::transaction(function () use ($request, $address, $validated): void {
            if ($validated['is_default']) {
                $request->user()->addresses()
                    ->whereKeyNot($address->getKey())
                    ->update(['is_default' => false]);
            }

            $address->update($validated);
        });

        return response()->json(['data' => $address->fresh()]);
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);
        $address->delete();

        return response()->json(['message' => 'Address deleted.']);
    }

    private function validated(Request $request): array
    {
        $validated = Validator::make($request->all(), [
            'label' => ['required', 'string', 'max:100'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'country' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'street' => ['required', 'string', 'max:255'],
            'building' => ['sometimes', 'nullable', 'string', 'max:255'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'is_default' => ['sometimes', 'boolean'],
        ])->validate();

        return array_merge([
            'building' => null,
            'postal_code' => null,
            'notes' => null,
            'is_default' => false,
        ], $validated);
    }

    private function authorizeAddress(Request $request, Address $address): void
    {
        if ((int) $address->user_id !== (int) $request->user()->getKey()) {
            abort(404);
        }
    }
}
