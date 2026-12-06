<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Support\CaseInsensitiveSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminBuildingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Building::query()->withCount('rooms')->orderBy('name');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                CaseInsensitiveSearch::where($q, 'name', $search);
                CaseInsensitiveSearch::where($q, 'number', $search, or: true);
                CaseInsensitiveSearch::where($q, 'city', $search, or: true);
                CaseInsensitiveSearch::where($q, 'address', $search, or: true);
            });
        }

        if ($request->filled('is_active')) {
            $isActive = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        $buildings = $query->get()->map(function (Building $b) {
            return [
                'id' => $b->id,
                'name' => $b->name,
                'number' => $b->number,
                'city' => $b->city,
                'address' => $b->address,
                'floors_count' => $b->floors_count,
                'latitude' => $b->latitude !== null ? (float) $b->latitude : null,
                'longitude' => $b->longitude !== null ? (float) $b->longitude : null,
                'description' => $b->description,
                'is_active' => (bool) $b->is_active,
                'rooms_count' => (int) ($b->rooms_count ?? 0),
                'created_at' => optional($b->created_at)->toISOString(),
                'updated_at' => optional($b->updated_at)->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Buildings retrieved successfully.',
            'data' => $buildings,
        ]);
    }

    public function show(Building $building): JsonResponse
    {
        $building->loadCount('rooms');

        return response()->json([
            'success' => true,
            'message' => 'Building retrieved successfully.',
            'data' => [
                'id' => $building->id,
                'name' => $building->name,
                'number' => $building->number,
                'city' => $building->city,
                'address' => $building->address,
                'floors_count' => $building->floors_count,
                'latitude' => $building->latitude !== null ? (float) $building->latitude : null,
                'longitude' => $building->longitude !== null ? (float) $building->longitude : null,
                'description' => $building->description,
                'is_active' => (bool) $building->is_active,
                'rooms_count' => (int) ($building->rooms_count ?? 0),
                'created_at' => optional($building->created_at)->toISOString(),
                'updated_at' => optional($building->updated_at)->toISOString(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number' => ['required', 'string', 'max:255', 'unique:buildings,number'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'floors_count' => ['required', 'integer', 'min:1'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string'],
        ]);

        $building = Building::create([
            'name' => $validated['name'],
            'number' => $validated['number'],
            'city' => $validated['city'] ?? null,
            'address' => $validated['address'] ?? null,
            'floors_count' => (int) $validated['floors_count'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Building created successfully.',
            'data' => $building,
        ], 201);
    }

    public function update(Request $request, Building $building): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'number' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('buildings', 'number')->ignore($building->id)],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'floors_count' => ['sometimes', 'required', 'integer', 'min:1'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string'],
        ]);

        $building->fill($validated);
        $building->save();

        return response()->json([
            'success' => true,
            'message' => 'Building updated successfully.',
            'data' => $building->fresh(),
        ]);
    }

    public function destroy(Building $building): JsonResponse
    {
        $building->delete();

        return response()->json([
            'success' => true,
            'message' => 'Building deleted successfully.',
            'data' => null,
        ]);
    }
}
