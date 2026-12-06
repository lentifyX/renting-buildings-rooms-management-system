<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Status;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ReservationPricingService
{
    /**
     * @return array{nights:int,base_amount:float,price:float}
     */
    public function calculate(Room $room, string $checkInDate, string $checkOutDate): array
    {
        $checkIn = Carbon::parse($checkInDate)->startOfDay();
        $checkOut = Carbon::parse($checkOutDate)->startOfDay();
        $nights = $checkIn->diffInDays($checkOut);

        if ($nights < 1) {
            throw ValidationException::withMessages([
                'check_out_date' => 'The check-out date must be after the check-in date.',
            ]);
        }

        $baseAmount = round($nights * (float) $room->price, 2);
        $taxRate = (float) Setting::getValue('tax_rate', 0);
        $taxAmount = round($baseAmount * ($taxRate / 100), 2);
        $total = round($baseAmount + $taxAmount, 2);

        return [
            'nights' => $nights,
            'base_amount' => $baseAmount,
            'price' => $total,
        ];
    }

    public function assertAvailable(int $roomId, string $checkInDate, string $checkOutDate, ?int $ignoreReservationId = null, string $errorKey = 'check_in_date'): void
    {
        // Serialize availability checks per room to prevent overlapping inserts.
        Room::query()->whereKey($roomId)->lockForUpdate()->first();

        $cancelledId = Status::query()->where('status', Status::CANCELLED)->value('id');

        $conflict = Reservation::query()
            ->where('room_id', $roomId)
            ->when($cancelledId, fn ($q) => $q->where('status_id', '!=', $cancelledId))
            ->when($ignoreReservationId, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->whereDate('check_in_date', '<', $checkOutDate)
            ->whereDate('check_out_date', '>', $checkInDate)
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                $errorKey => 'The selected dates conflict with an existing reservation for this room.',
            ]);
        }
    }
}
