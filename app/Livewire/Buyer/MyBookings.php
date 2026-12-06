<?php

namespace App\Livewire\Buyer;

use App\Models\Reservation;
use App\Models\Setting;
use App\Models\Status;
use App\Models\User;
use App\Services\ReservationBookingService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class MyBookings extends Component
{
    public string $statusFilter = '';

    public ?string $successMessage = null;

    public function updatedStatusFilter(): void
    {
        $this->validate([
            'statusFilter' => ['nullable', 'integer', 'exists:statuses,id'],
        ]);
    }

    public function cancelReservation(int $reservationId, ReservationBookingService $booking): void
    {
        $buyer = $this->currentBuyer();
        $this->successMessage = null;
        $this->resetValidation('status');
        $reservation = Reservation::query()
            ->where('user_id', $buyer->id)
            ->findOrFail($reservationId);

        $booking->cancelByBuyer($reservation, $buyer);
        $this->successMessage = "Booking {$reservation->booking_code} has been cancelled.";
    }

    public function render()
    {
        $buyer = $this->currentBuyer();
        $query = Reservation::query()
            ->with(['room.building', 'status'])
            ->where('user_id', $buyer->id)
            ->orderByDesc('created_at');

        if ($this->statusFilter !== '') {
            $query->where('status_id', (int) $this->statusFilter);
        }

        return view('livewire.buyer.my-bookings', [
            'buyer' => $buyer,
            'reservations' => $query->get(),
            'statuses' => Status::query()->orderBy('id')->get(),
            'currency' => Setting::getValue('currency_symbol', '$'),
        ])->title('My Bookings — Blue Rent');
    }

    private function currentBuyer(): User
    {
        $buyer = auth()->user();
        abort_unless($buyer && $buyer->hasRole('buyer'), 403);

        return $buyer;
    }
}
