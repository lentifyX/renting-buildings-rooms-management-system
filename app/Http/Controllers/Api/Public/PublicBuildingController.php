<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Support\CaseInsensitiveSearch;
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
                CaseInsensitiveSearch::where($q, 'name', $search);
                CaseInsensitiveSearch::where($q, 'number', $search, or: true);
                CaseInsensitiveSearch::where($q, 'city', $search, or: true);
                CaseInsensitiveSearch::where($q, 'address', $search, or: true);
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
