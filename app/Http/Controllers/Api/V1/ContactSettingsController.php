<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ContactSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'data' => $this->contactSettings(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'quote_email' => ['required', 'email', 'max:254'],
            'whatsapp_phone' => ['required', 'regex:/^\+?[1-9]\d{7,14}$/'],
        ]);

        foreach ($validated as $key => $value) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => trim($value)],
            );
        }

        return response()->json([
            'data' => $this->contactSettings(),
            'message' => 'Contact settings updated.',
        ]);
    }

    /**
     * @return array{quote_email: string, whatsapp_phone: string}
     */
    private function contactSettings(): array
    {
        $stored = SiteSetting::query()
            ->whereIn('key', ['quote_email', 'whatsapp_phone'])
            ->pluck('value', 'key');

        return [
            'quote_email' => $stored->get('quote_email', config('contact.quote_email')),
            'whatsapp_phone' => $stored->get('whatsapp_phone', config('contact.whatsapp_phone')),
        ];
    }
}
