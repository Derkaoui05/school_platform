<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Setting::query()->orderBy('key')->get(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array', 'min:1'],
            'settings.*.key' => ['required', 'string', 'max:100'],
            'settings.*.value' => ['present'],
            'settings.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = [];
        foreach ($validated['settings'] as $item) {
            $updated[] = Setting::setValue($item['key'], $item['value'], $item['description'] ?? null);
        }

        return response()->json(['data' => $updated]);
    }
}
