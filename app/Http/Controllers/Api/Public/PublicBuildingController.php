<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Building;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicBuildingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Building::query()
            ->where('is_active', true)
            ->withCount(['rooms' => function ($q) {
                $q->where('is_available', true);
            }])
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('number', 'ilike', "%{$search}%")
                    ->orWhere('city', 'ilike', "%{$search}%")
                    ->orWhere('address', 'ilike', "%{$search}%");
            });
        }

        $buildings = $query->get()->map(function (Building $b) {
            return [
                'id' => $b->id,
                'name' => $b->name,
                'number' => $b->number,
                'city' => $b->city,
                'address' => $b->address,
                'floors_count' => $b->floors_count,
                'latitude' => $b->latitude,
                'longitude' => $b->longitude,
                'description' => $b->description,
                'is_active' => (bool) $b->is_active,
                'available_rooms_count' => (int) ($b->rooms_count ?? 0),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Buildings retrieved successfully.',
            'data' => $buildings,
        ]);
    }
}
