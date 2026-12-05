<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminSettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Settings retrieved successfully.',
            'data' => Setting::publicValues(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate(Setting::validationRules());

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value);
        }

        Cache::forget('app.settings');

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully.',
            'data' => Setting::publicValues(),
        ]);
    }
}
