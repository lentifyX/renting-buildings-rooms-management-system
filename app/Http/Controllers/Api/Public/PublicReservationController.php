<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ReservationLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class PublicReservationController extends Controller
{
    public function lookup(string $bookingCode, ReservationLookupService $lookup): JsonResponse
    {
        $validator = Validator::make(
            ['booking_code' => $bookingCode],
            ['booking_code' => ['required', 'size:5', 'alpha_num:ascii']]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'The booking code must be exactly 5 alphanumeric characters.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $reservation = $lookup->findByCode($bookingCode);

        if (! $reservation) {
            return response()->json([
                'success' => false,
                'message' => 'Reservation not found.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reservation retrieved successfully.',
            'data' => $this->transform($reservation),
        ]);
    }

    private function transform(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'booking_code' => $reservation->booking_code,
            'status' => $reservation->status ? [
                'id' => $reservation->status->id,
                'status' => $reservation->status->status,
                'color' => $reservation->status->color,
            ] : null,
            'room' => $reservation->room ? [
                'id' => $reservation->room->id,
                'number' => $reservation->room->number,
                'name' => $reservation->room->name,
                'building_name' => $reservation->room->building?->name,
            ] : null,
            'building' => $reservation->room?->building ? [
                'id' => $reservation->room->building->id,
                'name' => $reservation->room->building->name,
                'number' => $reservation->room->building->number,
                'city' => $reservation->room->building->city,
            ] : null,
            'guest_name' => $reservation->guest_name,
            'check_in_date' => $reservation->check_in_date?->toDateString(),
            'check_out_date' => $reservation->check_out_date?->toDateString(),
            'check_in_time' => $reservation->check_in_time,
            'nights' => $reservation->nights,
            'price' => (float) $reservation->price,
        ];
    }
}
