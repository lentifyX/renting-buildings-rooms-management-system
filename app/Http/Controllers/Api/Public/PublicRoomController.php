<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicRoomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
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
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%")
                    ->orWhere('bed_type', 'ilike', "%{$search}%")
                    ->orWhere('number', 'ilike', "%{$search}%")
                    ->orWhereHas('building', function ($bq) use ($search) {
                        $bq->where('name', 'ilike', "%{$search}%")
                            ->orWhere('number', 'ilike', "%{$search}%");
                    });
            });
        }

        $checkIn = $request->filled('check_in') ? $request->check_in : null;
        $checkOut = $request->filled('check_out') ? $request->check_out : null;
        $withAvailability = $checkIn && $checkOut;

        $rooms = $query->get();

        if ($withAvailability) {
            $unavailableIds = $this->unavailableRoomIdsForRange($checkIn, $checkOut, $rooms->pluck('id')->all());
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

    public function show(Request $request, $id): JsonResponse
    {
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
        if ($request->filled('check_in') && $request->filled('check_out')) {
            $unavailableIds = $this->unavailableRoomIdsForRange($request->check_in, $request->check_out, [$room->id]);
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

    private function unavailableRoomIdsForRange($checkIn, $checkOut, array $roomIds): array
    {
        if (empty($roomIds)) {
            return [];
        }
        return Reservation::query()
            ->whereIn('room_id', $roomIds)
            ->whereHas('status', fn ($q) => $q->where('status', '!=', 'Cancelled'))
            ->where(function ($q) use ($checkIn, $checkOut) {
                $q->where('check_in', '<', $checkOut)
                    ->where('check_out', '>', $checkIn);
            })
            ->pluck('room_id')
            ->unique()
            ->values()
            ->all();
    }
}
