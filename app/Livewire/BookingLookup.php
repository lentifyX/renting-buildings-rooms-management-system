<?php

namespace App\Livewire;

use App\Models\Reservation;
use App\Services\ReservationLookupService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class BookingLookup extends Component
{
    public string $bookingCode = '';

    public ?int $reservationId = null;

    public ?string $missingCode = null;

    public function mount(ReservationLookupService $lookup): void
    {
        $code = request()->query('code');

        if (is_string($code) && preg_match('/^[a-z0-9]{5}$/i', $code) === 1) {
            $this->bookingCode = strtoupper($code);
            $this->lookupReservation($lookup);
        }
    }

    public function lookupReservation(ReservationLookupService $lookup): void
    {
        $this->reservationId = null;
        $this->missingCode = null;

        $validated = $this->validate([
            'bookingCode' => ['required', 'string', 'size:5', 'alpha_num:ascii'],
        ]);

        $this->bookingCode = strtoupper($validated['bookingCode']);
        $reservation = $lookup->findByCode($this->bookingCode);

        $this->reservationId = $reservation?->id;
        $this->missingCode = $reservation ? null : $this->bookingCode;
    }

    public function clearLookup(): void
    {
        $this->reset(['bookingCode', 'reservationId', 'missingCode']);
        $this->resetValidation();
    }

    public function render()
    {
        $reservation = $this->reservationId
            ? Reservation::query()->with(['room.building', 'status'])->find($this->reservationId)
            : null;

        return view('livewire.booking-lookup', [
            'reservation' => $reservation,
        ])->title('Check Reservation Status — Blue Rent');
    }
}
