<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\RoomAvailabilityService;
use App\Support\CaseInsensitiveSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicRoomController extends Controller
{
    public function index(Request $request, RoomAvailabilityService $availability): JsonResponse
    {
        $validatedDates = $request->validate([
            'check_in' => ['nullable', 'required_with:check_out', 'date_format:Y-m-d'],
            'check_out' => ['nullable', 'required_with:check_in', 'date_format:Y-m-d', 'after:check_in'],
        ]);

        $query = Room::query()
            ->with('building')
            ->where('is_available', true)
            ->whereHas('building', fn ($q) => $q->where('is_active', true))
            ->orderBy('building_id')
            ->orderBy('number');

        if ($request->filled('building_id')) {
            $query->where('building_id', (int) $request->building_id);
        }

        if ($request->filled('guests')) {
            $query->where('people_number', '>=', (int) $request->guests);
        }

        if ($request->filled('category')) {
            $category = (string) $request->category;
            if ($category === 'solo') {
                $query->where('people_number', '<=', 2);
            } elseif ($category === 'family') {
                $query->where('people_number', '>=', 3);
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

        $checkIn = $validatedDates['check_in'] ?? null;
        $checkOut = $validatedDates['check_out'] ?? null;
        $withAvailability = $checkIn && $checkOut;

        $rooms = $query->get();

        if ($withAvailability) {
            $unavailableIds = $availability->unavailableRoomIds($checkIn, $checkOut, $rooms->pluck('id')->all());
            $rooms = $rooms->map(function (Room $room) use ($unavailableIds) {
                $room->setAttribute('is_available_for_dates', ! in_array($room->id, $unavailableIds, true));

                return $room;
            });
        }

        $data = $rooms->map(function (Room $room) {
            $payload = [
                'id' => $room->id,
                'building_id' => $room->building_id,
                'building' => $room->building ? [
                    'id' => $room->building->id,
                    'name' => $room->building->name,
                    'number' => $room->building->number,
                    'city' => $room->building->city,
                ] : null,
                'number' => $room->number,
                'name' => $room->name,
                'display_title' => $room->display_title,
                'floor' => $room->floor,
                'people_number' => $room->people_number,
                'room_price' => $room->room_price !== null ? (float) $room->room_price : null,
                'size_sqm' => $room->size_sqm,
                'bed_type' => $room->bed_type,
                'description' => $room->description,
                'image' => $room->image,
                'is_available' => (bool) $room->is_available,
            ];
            if ($room->getAttribute('is_available_for_dates') !== null) {
                $payload['is_available_for_dates'] = (bool) $room->getAttribute('is_available_for_dates');
            }

            return $payload;
        });

        return response()->json([
            'success' => true,
            'message' => 'Rooms retrieved successfully.',
            'data' => $data,
        ]);
    }

    public function show(Request $request, $id, RoomAvailabilityService $availability): JsonResponse
    {
        $validatedDates = $request->validate([
            'check_in' => ['nullable', 'required_with:check_out', 'date_format:Y-m-d'],
            'check_out' => ['nullable', 'required_with:check_in', 'date_format:Y-m-d', 'after:check_in'],
        ]);

        $room = Room::query()
            ->with('building')
            ->where('is_available', true)
            ->whereHas('building', fn ($q) => $q->where('is_active', true))
            ->find($id);

        if (! $room) {
            return response()->json([
                'success' => false,
                'message' => 'Room not found.',
                'data' => null,
            ], 404);
        }

        $isAvailableForDates = null;
        if (isset($validatedDates['check_in'], $validatedDates['check_out'])) {
            $unavailableIds = $availability->unavailableRoomIds(
                $validatedDates['check_in'],
                $validatedDates['check_out'],
                [$room->id]
            );
            $isAvailableForDates = ! in_array($room->id, $unavailableIds, true);
        }

        $payload = [
            'id' => $room->id,
            'building_id' => $room->building_id,
            'building' => $room->building ? [
                'id' => $room->building->id,
                'name' => $room->building->name,
                'number' => $room->building->number,
                'city' => $room->building->city,
                'address' => $room->building->address,
            ] : null,
            'number' => $room->number,
            'name' => $room->name,
            'display_title' => $room->display_title,
            'floor' => $room->floor,
            'people_number' => $room->people_number,
            'room_price' => $room->room_price !== null ? (float) $room->room_price : null,
            'size_sqm' => $room->size_sqm,
            'bed_type' => $room->bed_type,
            'description' => $room->description,
            'image' => $room->image,
            'is_available' => (bool) $room->is_available,
        ];
        if ($isAvailableForDates !== null) {
            $payload['is_available_for_dates'] = $isAvailableForDates;
        }

        return response()->json([
            'success' => true,
            'message' => 'Room retrieved successfully.',
            'data' => $payload,
        ]);
    }
}
