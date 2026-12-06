<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Status;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RoomAvailabilityService
{
    public function lockRoom(int $roomId): Room
    {
        return Room::query()->whereKey($roomId)->lockForUpdate()->firstOrFail();
    }

    public function lockBookableRoom(int $roomId): Room
    {
        $room = $this->lockRoom($roomId);

        if (! $room->is_available) {
            throw ValidationException::withMessages([
                'room_id' => 'The selected room is not available for booking.',
            ]);
        }

        return $room;
    }

    public function assertNoConflict(
        int $roomId,
        string $checkInDate,
        string $checkOutDate,
        ?int $ignoreReservationId = null,
        string $errorKey = 'check_in_date'
    ): void {
        $this->validateDateRange($checkInDate, $checkOutDate);

        $conflict = Reservation::query()
            ->where('room_id', $roomId)
            ->whereHas('status', fn ($query) => $query->where('status', '!=', Status::CANCELLED))
            ->when($ignoreReservationId, fn ($query) => $query->where('id', '!=', $ignoreReservationId))
            ->whereDate('check_in_date', '<', $checkOutDate)
            ->whereDate('check_out_date', '>', $checkInDate)
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                $errorKey => 'The selected dates conflict with an existing reservation for this room.',
            ]);
        }
    }

    public function unavailableRoomIds(string $checkInDate, string $checkOutDate, array $roomIds): array
    {
        $this->validateDateRange($checkInDate, $checkOutDate);

        if ($roomIds === []) {
            return [];
        }

        return Reservation::query()
            ->whereIn('room_id', $roomIds)
            ->whereHas('status', fn ($query) => $query->where('status', '!=', Status::CANCELLED))
            ->whereDate('check_in_date', '<', $checkOutDate)
            ->whereDate('check_out_date', '>', $checkInDate)
            ->pluck('room_id')
            ->unique()
            ->values()
            ->all();
    }

    public function isAvailable(int $roomId, string $checkInDate, string $checkOutDate): bool
    {
        $room = Room::query()->find($roomId);

        if (! $room || ! $room->is_available) {
            return false;
        }

        return ! in_array(
            $roomId,
            $this->unavailableRoomIds($checkInDate, $checkOutDate, [$roomId]),
            true
        );
    }

    private function validateDateRange(string $checkInDate, string $checkOutDate): void
    {
        Validator::make([
            'check_in_date' => $checkInDate,
            'check_out_date' => $checkOutDate,
        ], [
            'check_in_date' => ['required', 'date_format:Y-m-d'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
        ])->validate();
    }
}
