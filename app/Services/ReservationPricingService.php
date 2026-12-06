<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class ReservationPricingService
{
    /**
     * @return array{nights:int,base_amount:float,price:float}
     */
    public function calculate(Room $room, string $checkInDate, string $checkOutDate): array
    {
        Validator::make([
            'check_in_date' => $checkInDate,
            'check_out_date' => $checkOutDate,
        ], [
            'check_in_date' => ['required', 'date_format:Y-m-d'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
        ])->validate();

        $checkIn = Carbon::createFromFormat('!Y-m-d', $checkInDate);
        $checkOut = Carbon::createFromFormat('!Y-m-d', $checkOutDate);
        $nights = (int) $checkIn->diffInDays($checkOut);

        $baseAmount = round($nights * (float) $room->room_price, 2);
        $taxRate = (float) Setting::getValue('tax_rate', 0);
        $taxAmount = round($baseAmount * ($taxRate / 100), 2);
        $total = round($baseAmount + $taxAmount, 2);

        return [
            'nights' => $nights,
            'base_amount' => $baseAmount,
            'price' => $total,
        ];
    }
}
