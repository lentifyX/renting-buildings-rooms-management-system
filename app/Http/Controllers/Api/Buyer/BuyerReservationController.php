<?php

namespace App\Http\Controllers\Api\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationBookingService;
use App\Services\ReservationLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BuyerReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->authorizedUser($request, allowAdmin: true);
        $validated = $request->validate([
            'status_id' => ['nullable', 'integer', 'exists:statuses,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Reservation::query()
            ->with(['room.building', 'status'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at');

        if (isset($validated['status_id'])) {
            $query->where('status_id', $validated['status_id']);
        }

        $reservations = $query->paginate($validated['per_page'] ?? 15);

        return response()->json([
            'success' => true,
            'message' => 'Buyer reservations retrieved successfully.',
            'data' => [
                'reservations' => $reservations->getCollection()
                    ->map(fn (Reservation $reservation) => $this->transform($reservation))
                    ->values(),
                'pagination' => [
                    'current_page' => $reservations->currentPage(),
                    'last_page' => $reservations->lastPage(),
                    'per_page' => $reservations->perPage(),
                    'total' => $reservations->total(),
                ],
            ],
        ]);
    }

    public function show(
        Request $request,
        string $bookingCode,
        ReservationLookupService $lookup
    ): JsonResponse {
        $user = $this->authorizedUser($request, allowAdmin: true);
        $this->validateBookingCode($bookingCode);
        $reservation = $lookup->findByCode($bookingCode);

        if (! $reservation) {
            return $this->notFound();
        }

        abort_unless((int) $reservation->user_id === (int) $user->id, 403);

        return response()->json([
            'success' => true,
            'message' => 'Buyer reservation retrieved successfully.',
            'data' => $this->transform($reservation),
        ]);
    }

    public function cancel(
        Request $request,
        string $bookingCode,
        ReservationLookupService $lookup,
        ReservationBookingService $booking
    ): JsonResponse {
        $user = $this->authorizedUser($request);
        $this->validateBookingCode($bookingCode);
        $reservation = $lookup->findByCode($bookingCode);

        if (! $reservation) {
            return $this->notFound();
        }

        abort_unless((int) $reservation->user_id === (int) $user->id, 403);

        $reservation = $booking->cancelByBuyer($reservation, $user);
        $reservation->load(['room.building', 'status']);

        return response()->json([
            'success' => true,
            'message' => 'Reservation cancelled successfully.',
            'data' => $this->transform($reservation),
        ]);
    }

    private function authorizedUser(Request $request, bool $allowAdmin = false): User
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->hasRole('buyer') || ($allowAdmin && $user->hasRole('admin'))),
            403
        );

        return $user;
    }

    private function validateBookingCode(string $bookingCode): void
    {
        $validator = Validator::make(
            ['booking_code' => $bookingCode],
            ['booking_code' => ['required', 'size:5', 'alpha_num:ascii']]
        );

        if ($validator->fails()) {
            abort(response()->json([
                'success' => false,
                'message' => 'The booking code must be exactly 5 alphanumeric characters.',
                'errors' => $validator->errors(),
            ], 422));
        }
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Reservation not found.',
            'data' => null,
        ], 404);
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
            'guest_name' => $reservation->guest_name,
            'guest_email' => $reservation->guest_email,
            'guest_phone' => $reservation->guest_phone,
            'guests_count' => $reservation->guests_count,
            'check_in_date' => $reservation->check_in_date?->toDateString(),
            'check_out_date' => $reservation->check_out_date?->toDateString(),
            'check_in_time' => $reservation->check_in_time,
            'nights' => $reservation->nights,
            'base_amount' => (float) $reservation->base_amount,
            'price' => (float) $reservation->price,
            'notes' => $reservation->notes,
            'created_at' => $reservation->created_at?->toISOString(),
        ];
    }
}
