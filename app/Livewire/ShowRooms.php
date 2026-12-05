<?php

namespace App\Livewire;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class ShowRooms extends Component
{
    public string $search = '';

    public string $buildingId = 'all';

    public string $checkIn = '';

    public string $checkOut = '';

    public string $guests = '';

    public string $category = 'all';

    public ?int $quickViewRoomId = null;

    public function mount(): void
    {
        $this->checkIn = request()->query('check_in', '');
        $this->checkOut = request()->query('check_out', '');
        $this->guests = request()->query('guests', '');
        $b = request()->query('building_id');
        if ($b) {
            $this->buildingId = (string) $b;
        }
        $c = request()->query('category');
        if ($c && in_array($c, ['all', 'solo', 'family'], true)) {
            $this->category = $c;
        }
    }

    public function setCategory(string $category): void
    {
        if (in_array($category, ['all', 'solo', 'family'], true)) {
            $this->category = $category;
        }
    }

    public function openQuickView(int $roomId): void
    {
        $this->quickViewRoomId = $roomId;
    }

    public function closeQuickView(): void
    {
        $this->quickViewRoomId = null;
    }

    public function goToReserve(int $roomId): void
    {
        $params = ['room' => $roomId];
        if ($this->checkIn) {
            $params['check_in'] = $this->checkIn;
        }
        if ($this->checkOut) {
            $params['check_out'] = $this->checkOut;
        }
        if ($this->guests !== '') {
            $params['guests'] = $this->guests;
        }
        $this->redirectRoute('reserve', $params);
    }

    private function unavailableRoomIdsForRange($checkIn, $checkOut, array $roomIds): array
    {
        if (empty($roomIds) || ! $checkIn || ! $checkOut) {
            return [];
        }
        return Reservation::query()
            ->whereIn('room_id', $roomIds)
            ->whereHas('status', fn ($q) => $q->where('status', '!=', 'Cancelled'))
            ->where(function ($q) use ($checkIn, $checkOut) {
                $q->where('check_in', '<', $checkOut)
                    ->where('check_out', '>', $checkIn);
            })
            ->pluck('room_id')
            ->unique()
            ->values()
            ->all();
    }

    public function render()
    {
        $buildings = Building::query()->active()->orderBy('name')->get();

        $roomsQuery = Room::query()
            ->with('building')
            ->where('is_available', true)
            ->whereHas('building', fn ($q) => $q->where('is_active', true))
            ->orderBy('building_id')
            ->orderBy('number');

        if ($this->buildingId !== 'all' && $this->buildingId !== '') {
            $roomsQuery->where('building_id', (int) $this->buildingId);
        }

        if ($this->guests !== '' && is_numeric($this->guests)) {
            $roomsQuery->where('people_number', '>=', (int) $this->guests);
        }

        if ($this->category === 'solo') {
            $roomsQuery->where('people_number', '<=', 2);
        } elseif ($this->category === 'family') {
            $roomsQuery->where('people_number', '>=', 3);
        }

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $roomsQuery->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%")
                    ->orWhere('bed_type', 'ilike', "%{$search}%")
                    ->orWhere('number', 'ilike', "%{$search}%")
                    ->orWhereHas('building', function ($bq) use ($search) {
                        $bq->where('name', 'ilike', "%{$search}%")
                            ->orWhere('number', 'ilike', "%{$search}%");
                    });
            });
        }

        $rooms = $roomsQuery->get();

        $unavailableIds = [];
        if ($this->checkIn && $this->checkOut) {
            $unavailableIds = $this->unavailableRoomIdsForRange($this->checkIn, $this->checkOut, $rooms->pluck('id')->all());
        }

        $quickViewRoom = null;
        $relatedRooms = collect();
        if ($this->quickViewRoomId) {
            $quickViewRoom = Room::query()
                ->with('building')
                ->where('is_available', true)
                ->whereHas('building', fn ($q) => $q->where('is_active', true))
                ->find($this->quickViewRoomId);
            if ($quickViewRoom) {
                $relatedRooms = Room::query()
                    ->with('building')
                    ->where('is_available', true)
                    ->whereHas('building', fn ($q) => $q->where('is_active', true))
                    ->where('building_id', $quickViewRoom->building_id)
                    ->where('id', '!=', $quickViewRoom->id)
                    ->orderBy('number')
                    ->limit(3)
                    ->get();
            } else {
                $this->quickViewRoomId = null;
            }
        }

        return view('livewire.show-rooms', [
            'buildings' => $buildings,
            'rooms' => $rooms,
            'unavailableIds' => $unavailableIds,
            'quickViewRoom' => $quickViewRoom,
            'relatedRooms' => $relatedRooms,
        ])->title('Rooms — Blue Rent');
    }
}
