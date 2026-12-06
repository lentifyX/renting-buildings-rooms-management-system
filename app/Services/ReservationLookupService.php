<?php

namespace App\Services;

use App\Models\Reservation;

class ReservationLookupService
{
    public function findByCode(string $bookingCode): ?Reservation
    {
        return Reservation::query()
            ->with(['room.building', 'status'])
            ->whereRaw('UPPER(booking_code) = ?', [strtoupper($bookingCode)])
            ->first();
    }
}
