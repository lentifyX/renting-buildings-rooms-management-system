<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ReservationBookingService
{
    public function __construct(
        private readonly ReservationPricingService $pricing,
        private readonly RoomAvailabilityService $availability
    ) {}

    public function createReservation(array $attributes, ?User $buyer = null): Reservation
    {
        return DB::transaction(function () use ($attributes, $buyer) {
            $room = $this->availability->lockBookableRoom((int) $attributes['room_id']);
            $this->assertGuestCount($room, (int) $attributes['guests_count']);
            $amounts = $this->pricing->calculate(
                $room,
                $attributes['check_in_date'],
                $attributes['check_out_date']
            );
            $statusId = $attributes['status_id'] ?? Status::query()
                ->where('status', Status::PENDING)
                ->firstOrFail()
                ->id;

            $status = Status::query()->findOrFail($statusId);
            if ($status->status !== Status::CANCELLED) {
                $this->availability->assertNoConflict(
                    $room->id,
                    $attributes['check_in_date'],
                    $attributes['check_out_date']
                );
            }

            return Reservation::create([
                'room_id' => $room->id,
                'status_id' => (int) $statusId,
                'user_id' => $buyer?->id ?? ($attributes['user_id'] ?? null),
                'guest_name' => $attributes['guest_name'],
                'guest_email' => $attributes['guest_email'],
                'guest_phone' => $attributes['guest_phone'] ?? null,
                'guests_count' => (int) $attributes['guests_count'],
                'check_in_date' => $attributes['check_in_date'],
                'check_out_date' => $attributes['check_out_date'],
                'check_in_time' => $attributes['check_in_time'] ?? null,
                'nights' => $amounts['nights'],
                'base_amount' => $amounts['base_amount'],
                'price' => $amounts['price'],
                'notes' => $attributes['notes'] ?? null,
            ]);
        });
    }

    public function updateReservation(
        Reservation $reservation,
        array $attributes,
        string $guestCountErrorKey = 'guests_count'
    ): Reservation {
        return DB::transaction(function () use ($reservation, $attributes, $guestCountErrorKey) {
            $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $room = $this->availability->lockBookableRoom((int) $attributes['room_id']);
            $this->assertGuestCount($room, (int) $attributes['guests_count'], $guestCountErrorKey);
            $amounts = $this->pricing->calculate(
                $room,
                $attributes['check_in_date'],
                $attributes['check_out_date']
            );
            $statusId = $attributes['status_id'] ?? $lockedReservation->status_id;
            $status = Status::query()->findOrFail($statusId);
            if ($status->status !== Status::CANCELLED) {
                $this->availability->assertNoConflict(
                    $room->id,
                    $attributes['check_in_date'],
                    $attributes['check_out_date'],
                    $reservation->id
                );
            }

            $lockedReservation->update([
                'room_id' => $room->id,
                'status_id' => (int) $statusId,
                'user_id' => array_key_exists('user_id', $attributes) ? $attributes['user_id'] : $lockedReservation->user_id,
                'guest_name' => $attributes['guest_name'],
                'guest_email' => $attributes['guest_email'],
                'guest_phone' => $attributes['guest_phone'] ?? null,
                'guests_count' => (int) $attributes['guests_count'],
                'check_in_date' => $attributes['check_in_date'],
                'check_out_date' => $attributes['check_out_date'],
                'check_in_time' => $attributes['check_in_time'] ?? null,
                'nights' => $amounts['nights'],
                'base_amount' => $amounts['base_amount'],
                'price' => $amounts['price'],
                'notes' => $attributes['notes'] ?? null,
            ]);

            return $lockedReservation->refresh();
        });
    }

    public function updateStatus(Reservation $reservation, int $statusId): Reservation
    {
        return DB::transaction(function () use ($reservation, $statusId) {
            $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $this->availability->lockRoom((int) $lockedReservation->room_id);
            $status = Status::query()->findOrFail($statusId);

            if ($status->status !== Status::CANCELLED) {
                $this->availability->assertNoConflict(
                    $lockedReservation->room_id,
                    $lockedReservation->check_in_date->toDateString(),
                    $lockedReservation->check_out_date->toDateString(),
                    $lockedReservation->id
                );
            }

            $lockedReservation->update(['status_id' => $status->id]);

            return $lockedReservation->refresh();
        });
    }

    public function cancelByBuyer(Reservation $reservation, User $buyer): Reservation
    {
        return DB::transaction(function () use ($reservation, $buyer) {
            $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if ((int) $lockedReservation->user_id !== (int) $buyer->id) {
                throw new AccessDeniedHttpException('You are not allowed to cancel this reservation.');
            }

            if ($lockedReservation->status()->value('status') !== Status::PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending reservations can be cancelled.',
                ]);
            }

            $cancelledStatus = Status::query()->where('status', Status::CANCELLED)->firstOrFail();
            $lockedReservation->update(['status_id' => $cancelledStatus->id]);

            return $lockedReservation->refresh();
        });
    }

    private function assertGuestCount(Room $room, int $guestCount, string $errorKey = 'guests_count'): void
    {
        if ($guestCount < 1 || $guestCount > (int) $room->people_number) {
            throw ValidationException::withMessages([
                $errorKey => 'Guests count must be between 1 and the room capacity.',
            ]);
        }
    }
}
