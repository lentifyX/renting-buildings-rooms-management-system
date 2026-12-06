<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Support\CaseInsensitiveSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRoomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Room::query()->with('building')->orderBy('building_id')->orderBy('number');

        if ($request->filled('building_id')) {
            $query->where('building_id', (int) $request->building_id);
        }

        if ($request->filled('is_available')) {
            $isAvailable = filter_var($request->is_available, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isAvailable !== null) {
                $query->where('is_available', $isAvailable);
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                CaseInsensitiveSearch::where($q, 'name', $search);
                CaseInsensitiveSearch::where($q, 'description', $search, or: true);
                CaseInsensitiveSearch::where($q, 'bed_type', $search, or: true);
                CaseInsensitiveSearch::where($q, 'number', $search, or: true, castToText: true);
                $q->orWhereHas('building', function ($bq) use ($search) {
                    CaseInsensitiveSearch::where($bq, 'name', $search);
                    CaseInsensitiveSearch::where($bq, 'number', $search, or: true, castToText: true);
                });
            });
        }

        $rooms = $query->get()->map(function (Room $room) {
            return [
                'id' => $room->id,
                'building_id' => $room->building_id,
                'building' => $room->building ? [
                    'id' => $room->building->id,
                    'name' => $room->building->name,
                    'number' => $room->building->number,
                ] : null,
                'number' => $room->number,
                'name' => $room->name,
                'floor' => $room->floor,
                'people_number' => $room->people_number,
                'room_price' => $room->room_price !== null ? (float) $room->room_price : null,
                'size_sqm' => $room->size_sqm,
                'bed_type' => $room->bed_type,
                'description' => $room->description,
                'image' => $room->image,
                'is_available' => (bool) $room->is_available,
                'created_at' => optional($room->created_at)->toISOString(),
                'updated_at' => optional($room->updated_at)->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Rooms retrieved successfully.',
            'data' => $rooms,
        ]);
    }

    public function show(Room $room): JsonResponse
    {
        $room->load('building');

        return response()->json([
            'success' => true,
            'message' => 'Room retrieved successfully.',
            'data' => [
                'id' => $room->id,
                'building_id' => $room->building_id,
                'building' => $room->building ? [
                    'id' => $room->building->id,
                    'name' => $room->building->name,
                    'number' => $room->building->number,
                ] : null,
                'number' => $room->number,
                'name' => $room->name,
                'floor' => $room->floor,
                'people_number' => $room->people_number,
                'room_price' => $room->room_price !== null ? (float) $room->room_price : null,
                'size_sqm' => $room->size_sqm,
                'bed_type' => $room->bed_type,
                'description' => $room->description,
                'image' => $room->image,
                'is_available' => (bool) $room->is_available,
                'created_at' => optional($room->created_at)->toISOString(),
                'updated_at' => optional($room->updated_at)->toISOString(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'number' => ['required', 'integer', 'min:1'],
            'name' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'integer', 'min:0'],
            'people_number' => ['required', 'integer', 'min:1'],
            'room_price' => ['required', 'numeric', 'min:1'],
            'size_sqm' => ['nullable', 'integer', 'min:0'],
            'bed_type' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $exists = Room::query()
            ->where('building_id', (int) $validated['building_id'])
            ->where('number', (int) $validated['number'])
            ->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'The given data was invalid.',
                'errors' => [
                    'number' => ['A room with this number already exists in the selected building.'],
                ],
            ], 422);
        }

        $room = Room::create([
            'building_id' => (int) $validated['building_id'],
            'number' => (int) $validated['number'],
            'name' => $validated['name'] ?? null,
            'floor' => array_key_exists('floor', $validated) && $validated['floor'] !== null ? (int) $validated['floor'] : null,
            'people_number' => (int) $validated['people_number'],
            'room_price' => $validated['room_price'],
            'size_sqm' => array_key_exists('size_sqm', $validated) && $validated['size_sqm'] !== null ? (int) $validated['size_sqm'] : null,
            'bed_type' => $validated['bed_type'] ?? null,
            'description' => $validated['description'] ?? null,
            'image' => $validated['image'] ?? null,
            'is_available' => array_key_exists('is_available', $validated) ? (bool) $validated['is_available'] : true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Room created successfully.',
            'data' => $room->load('building'),
        ], 201);
    }

    public function update(Request $request, Room $room): JsonResponse
    {
        $validated = $request->validate([
            'building_id' => ['sometimes', 'required', 'integer', 'exists:buildings,id'],
            'number' => ['sometimes', 'required', 'integer', 'min:1'],
            'name' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'integer', 'min:0'],
            'people_number' => ['sometimes', 'required', 'integer', 'min:1'],
            'room_price' => ['sometimes', 'required', 'numeric', 'min:1'],
            'size_sqm' => ['nullable', 'integer', 'min:0'],
            'bed_type' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $newBuildingId = array_key_exists('building_id', $validated) ? (int) $validated['building_id'] : (int) $room->building_id;
        $newNumber = array_key_exists('number', $validated) ? (int) $validated['number'] : (int) $room->number;

        if (array_key_exists('building_id', $validated) || array_key_exists('number', $validated)) {
            $exists = Room::query()
                ->where('building_id', $newBuildingId)
                ->where('number', $newNumber)
                ->where('id', '!=', $room->id)
                ->exists();
            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'The given data was invalid.',
                    'errors' => [
                        'number' => ['A room with this number already exists in the selected building.'],
                    ],
                ], 422);
            }
        }

        $room->fill([
            'building_id' => $newBuildingId,
            'number' => $newNumber,
            'name' => array_key_exists('name', $validated) ? $validated['name'] : $room->name,
            'floor' => array_key_exists('floor', $validated) ? ($validated['floor'] !== null ? (int) $validated['floor'] : null) : $room->floor,
            'people_number' => array_key_exists('people_number', $validated) ? (int) $validated['people_number'] : $room->people_number,
            'room_price' => array_key_exists('room_price', $validated) ? $validated['room_price'] : $room->room_price,
            'size_sqm' => array_key_exists('size_sqm', $validated) ? ($validated['size_sqm'] !== null ? (int) $validated['size_sqm'] : null) : $room->size_sqm,
            'bed_type' => array_key_exists('bed_type', $validated) ? $validated['bed_type'] : $room->bed_type,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $room->description,
            'image' => array_key_exists('image', $validated) ? $validated['image'] : $room->image,
            'is_available' => array_key_exists('is_available', $validated) ? (bool) $validated['is_available'] : $room->is_available,
        ]);
        $room->save();

        return response()->json([
            'success' => true,
            'message' => 'Room updated successfully.',
            'data' => $room->fresh()->load('building'),
        ]);
    }

    public function destroy(Room $room): JsonResponse
    {
        $room->delete();

        return response()->json([
            'success' => true,
            'message' => 'Room deleted successfully.',
            'data' => null,
        ]);
    }
}
