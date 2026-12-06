<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ReservationBookingService;
use App\Support\CaseInsensitiveSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Reservation::query()
            ->with(['room.building', 'status', 'user'])
            ->orderByDesc('check_in_date')
            ->orderByDesc('created_at');

        if ($request->filled('status_id')) {
            $query->where('status_id', (int) $request->status_id);
        }

        if ($request->filled('room_id')) {
            $query->where('room_id', (int) $request->room_id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                CaseInsensitiveSearch::where($q, 'booking_code', $search);
                CaseInsensitiveSearch::where($q, 'guest_name', $search, or: true);
                CaseInsensitiveSearch::where($q, 'guest_email', $search, or: true);
                $q->orWhereHas('room', function ($roomQuery) use ($search) {
                    CaseInsensitiveSearch::where($roomQuery, 'number', $search, castToText: true);
                    CaseInsensitiveSearch::where($roomQuery, 'name', $search, or: true);
                });
            });
        }

        $reservations = $query->get()->map(fn (Reservation $reservation) => $this->transform($reservation));

        return response()->json([
            'success' => true,
            'message' => 'Reservations retrieved.',
            'data' => $reservations,
        ]);
    }

    public function store(Request $request, ReservationBookingService $booking): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $reservation = $booking->createReservation($validated);

        $reservation->load(['room.building', 'status', 'user']);

        return response()->json([
            'success' => true,
            'message' => 'Reservation created successfully.',
            'data' => $this->transform($reservation),
        ], 201);
    }

    public function show(Reservation $reservation): JsonResponse
    {
        $reservation->load(['room.building', 'status', 'user']);

        return response()->json([
            'success' => true,
            'message' => 'Reservation retrieved.',
            'data' => $this->transform($reservation),
        ]);
    }

    public function update(Request $request, Reservation $reservation, ReservationBookingService $booking): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $reservation = $booking->updateReservation($reservation, $validated);

        $reservation->load(['room.building', 'status', 'user']);

        return response()->json([
            'success' => true,
            'message' => 'Reservation updated.',
            'data' => $this->transform($reservation),
        ]);
    }

    public function updateStatus(Request $request, Reservation $reservation, ReservationBookingService $booking): JsonResponse
    {
        $validated = $request->validate([
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
        ]);

        $reservation = $booking->updateStatus($reservation, (int) $validated['status_id']);
        $reservation->load(['room.building', 'status', 'user']);

        return response()->json([
            'success' => true,
            'message' => 'Reservation status updated.',
            'data' => $this->transform($reservation),
        ]);
    }

    public function destroy(Reservation $reservation): JsonResponse
    {
        $reservation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Reservation deleted.',
            'data' => null,
        ]);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['required', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'guests_count' => ['required', 'integer', 'min:1'],
            'check_in_date' => ['required', 'date_format:Y-m-d'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
            'check_in_time' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function transform(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'booking_code' => $reservation->booking_code,
            'room_id' => $reservation->room_id,
            'status_id' => $reservation->status_id,
            'user_id' => $reservation->user_id,
            'guest_name' => $reservation->guest_name,
            'guest_email' => $reservation->guest_email,
            'guest_phone' => $reservation->guest_phone,
            'guests_count' => (int) $reservation->guests_count,
            'check_in_date' => optional($reservation->check_in_date)->toDateString(),
            'check_out_date' => optional($reservation->check_out_date)->toDateString(),
            'check_in_time' => $reservation->check_in_time,
            'nights' => (int) $reservation->nights,
            'base_amount' => (float) $reservation->base_amount,
            'price' => (float) $reservation->price,
            'notes' => $reservation->notes,
            'status' => $reservation->status ? [
                'id' => $reservation->status->id,
                'status' => $reservation->status->status,
                'color' => $reservation->status->color,
            ] : null,
            'room' => $reservation->room ? [
                'id' => $reservation->room->id,
                'number' => $reservation->room->number,
                'name' => $reservation->room->name,
                'building' => $reservation->room->building ? [
                    'id' => $reservation->room->building->id,
                    'name' => $reservation->room->building->name,
                ] : null,
            ] : null,
            'user' => $reservation->user ? [
                'id' => $reservation->user->id,
                'name' => $reservation->user->name,
                'email' => $reservation->user->email,
            ] : null,
        ];
    }
}
