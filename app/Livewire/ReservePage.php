<?php

namespace App\Livewire;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Services\ReservationBookingService;
use App\Services\ReservationPricingService;
use App\Services\RoomAvailabilityService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class ReservePage extends Component
{
    public string $room_id = '';

    public string $check_in_date = '';

    public string $check_out_date = '';

    public string $check_in_time = '';

    public int $guests_count = 1;

    public string $guest_name = '';

    public string $guest_email = '';

    public string $guest_phone = '';

    public string $notes = '';

    public ?int $reservationId = null;

    public function mount(): void
    {
        $rooms = $this->bookableRooms();
        $requestedRoomId = request()->query('room');

        if ($requestedRoomId !== null) {
            $roomId = filter_var($requestedRoomId, FILTER_VALIDATE_INT);
            abort_unless($roomId !== false, 404);
            $room = $rooms->firstWhere('id', $roomId);
            abort_unless($room, 404);
            $this->room_id = (string) $room->id;
            $this->guests_count = min(2, (int) $room->people_number);
        } elseif ($rooms->isNotEmpty()) {
            $this->room_id = (string) $rooms->first()->id;
            $this->guests_count = min(2, (int) $rooms->first()->people_number);
        }

        $this->check_in_date = (string) request()->query('check_in', '');
        $this->check_out_date = (string) request()->query('check_out', '');
        $this->check_in_time = (string) Setting::getValue('default_check_in_time', '14:00');
        $this->guests_count = max(1, (int) request()->query('guests', $this->guests_count));

        if ($user = auth()->user()) {
            $this->guest_name = (string) $user->name;
            $this->guest_email = (string) $user->email;
            $this->guest_phone = (string) ($user->phone ?? '');
        }
    }

    public function updatedRoomId(): void
    {
        $room = $this->selectedBookableRoom();
        if ($room && $this->guests_count > (int) $room->people_number) {
            $this->guests_count = (int) $room->people_number;
        }
    }

    public function submitReservation(ReservationBookingService $booking): void
    {
        $validated = $this->validate([
            'room_id' => ['required', 'integer'],
            'check_in_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'guests_count' => ['required', 'integer', 'min:1'],
            'guest_name' => ['required', 'string', 'min:2', 'max:255'],
            'guest_email' => ['required', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $reservation = $booking->createReservation([
            ...$validated,
            'room_id' => (int) $validated['room_id'],
            'guest_phone' => $validated['guest_phone'] ?: null,
            'notes' => $validated['notes'] ?: null,
        ], auth()->user());

        $this->reservationId = $reservation->id;
        $this->resetValidation();
        $this->dispatch('reservation-created');
    }

    public function makeAnotherReservation(): void
    {
        $this->reservationId = null;
        $this->resetValidation();
    }

    public function render(
        ReservationPricingService $pricing,
        RoomAvailabilityService $availability
    ) {
        $rooms = $this->bookableRooms();
        $selectedRoom = $this->selectedBookableRoom();
        $pricingSummary = null;
        $isAvailableForDates = null;

        if ($selectedRoom && $this->check_in_date !== '' && $this->check_out_date !== '') {
            try {
                $pricingSummary = $pricing->calculate($selectedRoom, $this->check_in_date, $this->check_out_date);
                $isAvailableForDates = $availability->isAvailable(
                    $selectedRoom->id,
                    $this->check_in_date,
                    $this->check_out_date
                );
            } catch (ValidationException) {
                // Invalid or incomplete dates are reported when the form is submitted.
            }
        }

        $reservation = $this->reservationId
            ? Reservation::query()->with(['room.building', 'status'])->find($this->reservationId)
            : null;

        return view('livewire.reserve-page', [
            'rooms' => $rooms,
            'selectedRoom' => $selectedRoom,
            'pricingSummary' => $pricingSummary,
            'isAvailableForDates' => $isAvailableForDates,
            'reservation' => $reservation,
            'currency' => Setting::getValue('currency_symbol', '$'),
            'today' => now()->toDateString(),
        ])->title('Reserve Your Stay — Blue Rent');
    }

    private function bookableRooms()
    {
        return Room::query()
            ->with('building')
            ->where('is_available', true)
            ->whereHas('building', fn ($query) => $query->where('is_active', true))
            ->orderBy('building_id')
            ->orderBy('number')
            ->get();
    }

    private function selectedBookableRoom(): ?Room
    {
        if ($this->room_id === '' || ! ctype_digit($this->room_id)) {
            return null;
        }

        return Room::query()
            ->with('building')
            ->where('is_available', true)
            ->whereHas('building', fn ($query) => $query->where('is_active', true))
            ->find((int) $this->room_id);
    }
}
