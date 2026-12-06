<?php

namespace App\Livewire\Admin;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Status;
use App\Services\ReservationPricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class ReservationsManager extends Component
{
    public bool $showModal = false;

    public string $search = '';
    public $statusFilter = '';

    public ?int $expandedId = null;

    public string $guest_name = '';
    public string $guest_email = '';
    public string $guest_phone = '';
    public $room_id = '';
    public $status_id = '';
    public int $guests_count = 1;
    public string $check_in_date = '';
    public string $check_out_date = '';
    public string $check_in_time = '';
    public string $notes = '';

    public int $createNights = 0;
    public float $createBaseAmount = 0.0;
    public float $createTotal = 0.0;

    public array $edit = [];
    public string $toastMessage = '';

    public function mount(): void
    {
        $this->status_id = (string) (Status::query()->where('status', Status::PENDING)->value('id') ?? '');
        $this->recalculateCreateTotals();
    }

    public function openCreateModal(): void
    {
        $this->resetCreateForm();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function updated($name): void
    {
        if (in_array($name, ['room_id', 'check_in_date', 'check_out_date'], true)) {
            $this->recalculateCreateTotals();
        }
        if (str_starts_with($name, 'edit.')) {
            $parts = explode('.', $name);
            if (count($parts) === 3) {
                $id = (int) $parts[1];
                $field = $parts[2];
                if (in_array($field, ['room_id', 'check_in_date', 'check_out_date'], true)) {
                    $this->recalculateEditTotals($id);
                }
            }
        }
    }

    public function setStatusFilter($value): void
    {
        $this->statusFilter = $value === '' ? '' : (string) $value;
    }

    public function toggleExpand(int $id): void
    {
        if ($this->expandedId === $id) {
            $this->expandedId = null;
            return;
        }
        $this->expandedId = $id;
        $reservation = Reservation::with(['room.building', 'status'])->findOrFail($id);
        $this->edit[$id] = [
            'guest_name' => (string) $reservation->guest_name,
            'guest_email' => (string) $reservation->guest_email,
            'guest_phone' => (string) ($reservation->guest_phone ?? ''),
            'room_id' => (string) $reservation->room_id,
            'status_id' => (string) $reservation->status_id,
            'guests_count' => (int) $reservation->guests_count,
            'check_in_date' => optional($reservation->check_in_date)->format('Y-m-d'),
            'check_out_date' => optional($reservation->check_out_date)->format('Y-m-d'),
            'check_in_time' => (string) ($reservation->check_in_time ?? ''),
            'notes' => (string) ($reservation->notes ?? ''),
            'nights' => (int) $reservation->nights,
            'base_amount' => (float) $reservation->base_amount,
            'price' => (float) $reservation->price,
        ];
        $this->recalculateEditTotals($id);
    }

    public function createReservation(ReservationPricingService $pricing): void
    {
        $validated = $this->validate($this->rules());
        $room = Room::findOrFail((int) $validated['room_id']);
        $this->validateGuestCountForRoom($room, (int) $validated['guests_count']);

        DB::transaction(function () use ($validated, $room, $pricing) {
            $pricing->assertAvailable((int) $room->id, $validated['check_in_date'], $validated['check_out_date']);
            $amounts = $pricing->calculate($room, $validated['check_in_date'], $validated['check_out_date']);

            Reservation::create([
                'room_id' => $room->id,
                'status_id' => (int) $validated['status_id'],
                'guest_name' => $validated['guest_name'],
                'guest_email' => $validated['guest_email'],
                'guest_phone' => $validated['guest_phone'] ?: null,
                'guests_count' => (int) $validated['guests_count'],
                'check_in_date' => $validated['check_in_date'],
                'check_out_date' => $validated['check_out_date'],
                'check_in_time' => $validated['check_in_time'] ?: null,
                'nights' => $amounts['nights'],
                'base_amount' => $amounts['base_amount'],
                'price' => $amounts['price'],
                'notes' => $validated['notes'] ?: null,
            ]);
        });

        $this->showModal = false;
        $this->resetCreateForm();
        $this->toastMessage = 'Reservation created successfully.';
    }

    public function quickUpdateStatus(int $id, string $statusName): void
    {
        $status = Status::query()->where('status', $statusName)->firstOrFail();
        $reservation = Reservation::findOrFail($id);
        $reservation->update(['status_id' => $status->id]);
        $this->toastMessage = "Reservation {$reservation->booking_code} marked as {$statusName}.";
    }

    public function updateReservation(int $id, ReservationPricingService $pricing): void
    {
        $data = $this->edit[$id] ?? null;
        if (!$data) {
            return;
        }

        $validated = validator($data, $this->rules($id))->validate();
        $room = Room::findOrFail((int) $validated['room_id']);
        $this->validateGuestCountForRoom($room, (int) $validated['guests_count'], $id);

        DB::transaction(function () use ($id, $validated, $room, $pricing) {
            $pricing->assertAvailable((int) $room->id, $validated['check_in_date'], $validated['check_out_date'], $id);
            $amounts = $pricing->calculate($room, $validated['check_in_date'], $validated['check_out_date']);

            $reservation = Reservation::findOrFail($id);
            $reservation->update([
                'room_id' => $room->id,
                'status_id' => (int) $validated['status_id'],
                'guest_name' => $validated['guest_name'],
                'guest_email' => $validated['guest_email'],
                'guest_phone' => $validated['guest_phone'] ?: null,
                'guests_count' => (int) $validated['guests_count'],
                'check_in_date' => $validated['check_in_date'],
                'check_out_date' => $validated['check_out_date'],
                'check_in_time' => $validated['check_in_time'] ?: null,
                'nights' => $amounts['nights'],
                'base_amount' => $amounts['base_amount'],
                'price' => $amounts['price'],
                'notes' => $validated['notes'] ?: null,
            ]);
        });

        $this->toastMessage = 'Reservation updated successfully.';
        $this->expandedId = $id;
        $this->recalculateEditTotals($id);
    }

    public function deleteReservation(int $id): void
    {
        $reservation = Reservation::findOrFail($id);
        $code = $reservation->booking_code;
        $reservation->delete();
        unset($this->edit[$id]);
        if ($this->expandedId === $id) {
            $this->expandedId = null;
        }
        $this->toastMessage = "Reservation {$code} deleted.";
    }

    public function render()
    {
        $query = Reservation::query()
            ->with(['room.building', 'status', 'user'])
            ->orderByDesc('check_in_date')
            ->orderByDesc('created_at');

        if ($this->statusFilter !== '' && $this->statusFilter !== null) {
            $query->where('status_id', (int) $this->statusFilter);
        }

        $search = trim($this->search);
        if ($search !== '') {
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

        $reservations = $query->get();
        $statuses = Status::query()->orderBy('id')->get();
        $rooms = Room::query()->with('building')->orderBy('number')->get();

        $statusCounts = Reservation::query()
            ->selectRaw('status_id, COUNT(*) as aggregate')
            ->groupBy('status_id')
            ->pluck('aggregate', 'status_id');

        return view('livewire.admin.reservations-manager', [
            'reservations' => $reservations,
            'statuses' => $statuses,
            'rooms' => $rooms,
            'statusCounts' => $statusCounts,
            'currency' => Setting::getValue('currency_symbol', '$'),
        ]);
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['required', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
            'guests_count' => ['required', 'integer', 'min:1'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'check_in_time' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string'],
        ];
    }

    private function validateGuestCountForRoom(Room $room, int $guestCount, ?int $editId = null): void
    {
        if ($guestCount > (int) $room->people_number) {
            $field = $editId ? "edit.$editId.guests_count" : 'guests_count';
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Guests count exceeds the room capacity.',
            ]);
        }
    }

    private function recalculateCreateTotals(): void
    {
        $this->createNights = 0;
        $this->createBaseAmount = 0.0;
        $this->createTotal = 0.0;

        if (!$this->room_id || !$this->check_in_date || !$this->check_out_date) {
            return;
        }
        $room = Room::find($this->room_id);
        if (!$room) {
            return;
        }
        try {
            $amounts = app(ReservationPricingService::class)->calculate($room, $this->check_in_date, $this->check_out_date);
            $this->createNights = $amounts['nights'];
            $this->createBaseAmount = $amounts['base_amount'];
            $this->createTotal = $amounts['price'];
        } catch (\Throwable $e) {
            // Keep zeros when dates are invalid; form validation will show the error on submit.
        }
    }

    private function recalculateEditTotals(int $id): void
    {
        if (!isset($this->edit[$id])) {
            return;
        }
        $row = $this->edit[$id];
        $this->edit[$id]['nights'] = (int) ($row['nights'] ?? 0);
        $this->edit[$id]['base_amount'] = (float) ($row['base_amount'] ?? 0);
        $this->edit[$id]['price'] = (float) ($row['price'] ?? 0);

        if (empty($row['room_id']) || empty($row['check_in_date']) || empty($row['check_out_date'])) {
            return;
        }
        $room = Room::find($row['room_id']);
        if (!$room) {
            return;
        }
        try {
            $amounts = app(ReservationPricingService::class)->calculate($room, $row['check_in_date'], $row['check_out_date']);
            $this->edit[$id]['nights'] = $amounts['nights'];
            $this->edit[$id]['base_amount'] = $amounts['base_amount'];
            $this->edit[$id]['price'] = $amounts['price'];
        } catch (\Throwable $e) {
            // Keep existing values until valid dates are provided.
        }
    }

    private function resetCreateForm(): void
    {
        $this->guest_name = '';
        $this->guest_email = '';
        $this->guest_phone = '';
        $this->room_id = '';
        $this->status_id = (string) (Status::query()->where('status', Status::PENDING)->value('id') ?? '');
        $this->guests_count = 1;
        $this->check_in_date = '';
        $this->check_out_date = '';
        $this->check_in_time = '';
        $this->notes = '';
        $this->createNights = 0;
        $this->createBaseAmount = 0.0;
        $this->createTotal = 0.0;
        $this->resetValidation();
    }
}
