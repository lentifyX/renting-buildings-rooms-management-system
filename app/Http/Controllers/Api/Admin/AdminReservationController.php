<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Status;
use App\Services\ReservationPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
                $q->where('booking_code', 'ilike', "%{$search}%")
                    ->orWhere('guest_name', 'ilike', "%{$search}%")
                    ->orWhere('guest_email', 'ilike', "%{$search}%")
                    ->orWhereHas('room', function ($roomQuery) use ($search) {
                        $roomQuery->whereRaw('CAST(number AS TEXT) ILIKE ?', ["%{$search}%"])
                            ->orWhere('name', 'ilike', "%{$search}%");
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

    public function store(Request $request, ReservationPricingService $pricing): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $room = Room::findOrFail((int) $validated['room_id']);
        $this->validateGuestCount($room, (int) $validated['guests_count']);

        $reservation = DB::transaction(function () use ($validated, $room, $pricing) {
            $pricing->assertAvailable($room->id, $validated['check_in_date'], $validated['check_out_date']);
            $amounts = $pricing->calculate($room, $validated['check_in_date'], $validated['check_out_date']);

            return Reservation::create($this->payload($validated, $room->id, $amounts));
        });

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

    public function update(Request $request, Reservation $reservation, ReservationPricingService $pricing): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $room = Room::findOrFail((int) $validated['room_id']);
        $this->validateGuestCount($room, (int) $validated['guests_count']);

        DB::transaction(function () use ($validated, $room, $pricing, $reservation) {
            $pricing->assertAvailable($room->id, $validated['check_in_date'], $validated['check_out_date'], $reservation->id);
            $amounts = $pricing->calculate($room, $validated['check_in_date'], $validated['check_out_date']);
            $reservation->update($this->payload($validated, $room->id, $amounts));
        });

        $reservation->load(['room.building', 'status', 'user']);

        return response()->json([
            'success' => true,
            'message' => 'Reservation updated.',
            'data' => $this->transform($reservation),
        ]);
    }

    public function updateStatus(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
        ]);

        $reservation->update(['status_id' => (int) $validated['status_id']]);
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
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'check_in_time' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function validateGuestCount(Room $room, int $guestCount): void
    {
        if ($guestCount > (int) $room->people_number) {
            throw ValidationException::withMessages([
                'guests_count' => 'Guests count exceeds the room capacity.',
            ]);
        }
    }

    /**
     * @param array{nights:int,base_amount:float,price:float} $amounts
     */
    private function payload(array $validated, int $roomId, array $amounts): array
    {
        return [
            'room_id' => $roomId,
            'status_id' => (int) $validated['status_id'],
            'user_id' => $validated['user_id'] ?? null,
            'guest_name' => $validated['guest_name'],
            'guest_email' => $validated['guest_email'],
            'guest_phone' => $validated['guest_phone'] ?? null,
            'guests_count' => (int) $validated['guests_count'],
            'check_in_date' => $validated['check_in_date'],
            'check_out_date' => $validated['check_out_date'],
            'check_in_time' => $validated['check_in_time'] ?? null,
            'nights' => $amounts['nights'],
            'base_amount' => $amounts['base_amount'],
            'price' => $amounts['price'],
            'notes' => $validated['notes'] ?? null,
        ];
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
