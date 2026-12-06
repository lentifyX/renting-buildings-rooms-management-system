<?php

namespace App\Livewire\Admin;

use App\Models\Building;
use App\Models\Room;
use App\Support\CaseInsensitiveSearch;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class RoomsManager extends Component
{
    public bool $showCreatePanel = false;

    public ?int $expandedRoomId = null;

    public string $search = '';
    public $filterBuildingId = '';

    public string $toastMessage = '';

    // Create form
    public $create_building_id = '';
    public $create_number = '';
    public string $create_name = '';
    public $create_floor = '';
    public $create_people_number = '';
    public $create_room_price = '';
    public $create_size_sqm = '';
    public string $create_bed_type = '';
    public string $create_description = '';
    public string $create_image = '';
    public bool $create_is_available = true;

    // Edit form
    public $edit_building_id = '';
    public $edit_number = '';
    public string $edit_name = '';
    public $edit_floor = '';
    public $edit_people_number = '';
    public $edit_room_price = '';
    public $edit_size_sqm = '';
    public string $edit_bed_type = '';
    public string $edit_description = '';
    public string $edit_image = '';
    public bool $edit_is_available = true;

    public function toggleCreatePanel(): void
    {
        $this->showCreatePanel = ! $this->showCreatePanel;
        if ($this->showCreatePanel) {
            $this->resetCreateForm();
        }
    }

    public function resetCreateForm(): void
    {
        $this->create_building_id = '';
        $this->create_number = '';
        $this->create_name = '';
        $this->create_floor = '';
        $this->create_people_number = '';
        $this->create_room_price = '';
        $this->create_size_sqm = '';
        $this->create_bed_type = '';
        $this->create_description = '';
        $this->create_image = '';
        $this->create_is_available = true;
        $this->resetValidation();
    }

    public function setFilterBuilding($id): void
    {
        $this->filterBuildingId = ($id === '' || $id === null || $id === 'all') ? '' : (string) $id;
    }

    public function toggleAccordion(int $roomId): void
    {
        if ($this->expandedRoomId === $roomId) {
            $this->expandedRoomId = null;
            $this->resetValidation();
            return;
        }

        $room = Room::findOrFail($roomId);
        $this->expandedRoomId = $roomId;

        $this->edit_building_id = (string) $room->building_id;
        $this->edit_number = (string) $room->number;
        $this->edit_name = (string) ($room->name ?? '');
        $this->edit_floor = $room->floor !== null ? (string) $room->floor : '';
        $this->edit_people_number = (string) $room->people_number;
        $this->edit_room_price = (string) $room->room_price;
        $this->edit_size_sqm = $room->size_sqm !== null ? (string) $room->size_sqm : '';
        $this->edit_bed_type = (string) ($room->bed_type ?? '');
        $this->edit_description = (string) ($room->description ?? '');
        $this->edit_image = (string) ($room->image ?? '');
        $this->edit_is_available = (bool) $room->is_available;
        $this->resetValidation();
    }

    public function createRoom(): void
    {
        $validated = $this->validate([
            'create_building_id' => ['required', 'integer', 'exists:buildings,id'],
            'create_number' => ['required', 'integer', 'min:1'],
            'create_name' => ['nullable', 'string', 'max:255'],
            'create_floor' => ['nullable', 'integer', 'min:0'],
            'create_people_number' => ['required', 'integer', 'min:1'],
            'create_room_price' => ['required', 'numeric', 'min:1'],
            'create_size_sqm' => ['nullable', 'integer', 'min:0'],
            'create_bed_type' => ['nullable', 'string', 'max:255'],
            'create_description' => ['nullable', 'string'],
            'create_image' => ['nullable', 'string', 'max:255'],
            'create_is_available' => ['boolean'],
        ], [
            'create_room_price.min' => 'The base rate must be at least 1.',
            'create_people_number.min' => 'The max guests must be at least 1.',
        ]);

        $exists = Room::query()
            ->where('building_id', (int) $validated['create_building_id'])
            ->where('number', (int) $validated['create_number'])
            ->exists();

        if ($exists) {
            $this->addError('create_number', 'A room with this number already exists in the selected building.');
            return;
        }

        DB::transaction(function () use ($validated) {
            Room::create([
                'building_id' => (int) $validated['create_building_id'],
                'number' => (int) $validated['create_number'],
                'name' => $validated['create_name'] ?: null,
                'floor' => $validated['create_floor'] === '' || $validated['create_floor'] === null ? null : (int) $validated['create_floor'],
                'people_number' => (int) $validated['create_people_number'],
                'room_price' => $validated['create_room_price'],
                'size_sqm' => $validated['create_size_sqm'] === '' || $validated['create_size_sqm'] === null ? null : (int) $validated['create_size_sqm'],
                'bed_type' => $validated['create_bed_type'] ?: null,
                'description' => $validated['create_description'] ?: null,
                'image' => $validated['create_image'] ?: null,
                'is_available' => (bool) $validated['create_is_available'],
            ]);
        });

        $this->showCreatePanel = false;
        $this->resetCreateForm();
        $this->toastMessage = 'New room unit created.';
    }

    public function saveRoom(int $roomId): void
    {
        $room = Room::findOrFail($roomId);

        $validated = $this->validate([
            'edit_building_id' => ['required', 'integer', 'exists:buildings,id'],
            'edit_number' => ['required', 'integer', 'min:1'],
            'edit_name' => ['nullable', 'string', 'max:255'],
            'edit_floor' => ['nullable', 'integer', 'min:0'],
            'edit_people_number' => ['required', 'integer', 'min:1'],
            'edit_room_price' => ['required', 'numeric', 'min:1'],
            'edit_size_sqm' => ['nullable', 'integer', 'min:0'],
            'edit_bed_type' => ['nullable', 'string', 'max:255'],
            'edit_description' => ['nullable', 'string'],
            'edit_image' => ['nullable', 'string', 'max:255'],
            'edit_is_available' => ['boolean'],
        ], [
            'edit_room_price.min' => 'The base rate must be at least 1.',
            'edit_people_number.min' => 'The max guests must be at least 1.',
        ]);

        $newBuildingId = (int) $validated['edit_building_id'];
        $newNumber = (int) $validated['edit_number'];

        $exists = Room::query()
            ->where('building_id', $newBuildingId)
            ->where('number', $newNumber)
            ->where('id', '!=', $room->id)
            ->exists();

        if ($exists) {
            $this->addError('edit_number', 'A room with this number already exists in the selected building.');
            return;
        }

        DB::transaction(function () use ($room, $validated, $newBuildingId, $newNumber) {
            $room->update([
                'building_id' => $newBuildingId,
                'number' => $newNumber,
                'name' => $validated['edit_name'] ?: null,
                'floor' => $validated['edit_floor'] === '' || $validated['edit_floor'] === null ? null : (int) $validated['edit_floor'],
                'people_number' => (int) $validated['edit_people_number'],
                'room_price' => $validated['edit_room_price'],
                'size_sqm' => $validated['edit_size_sqm'] === '' || $validated['edit_size_sqm'] === null ? null : (int) $validated['edit_size_sqm'],
                'bed_type' => $validated['edit_bed_type'] ?: null,
                'description' => $validated['edit_description'] ?: null,
                'image' => $validated['edit_image'] ?: null,
                'is_available' => (bool) $validated['edit_is_available'],
            ]);
        });

        $this->expandedRoomId = null;
        $this->toastMessage = 'Room #' . $room->number . ' configuration updated.';
    }

    public function toggleAvailability(int $roomId): void
    {
        $room = Room::findOrFail($roomId);
        $room->is_available = ! $room->is_available;
        $room->save();
        $this->toastMessage = 'Room #' . $room->number . ' is now ' . ($room->is_available ? 'Bookable' : 'Unavailable') . '.';
    }

    public function deleteRoom(int $roomId): void
    {
        $room = Room::findOrFail($roomId);
        $num = $room->number;
        $room->delete();
        if ($this->expandedRoomId === $roomId) {
            $this->expandedRoomId = null;
        }
        $this->toastMessage = 'Room #' . $num . ' deleted.';
    }

    public function render()
    {
        $buildings = Building::query()->orderBy('name')->get();

        $roomsQuery = Room::query()->with('building')->orderBy('building_id')->orderBy('number');

        if ($this->filterBuildingId !== '' && $this->filterBuildingId !== null) {
            $roomsQuery->where('building_id', (int) $this->filterBuildingId);
        }

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $roomsQuery->where(function ($q) use ($search) {
                CaseInsensitiveSearch::where($q, 'name', $search);
                CaseInsensitiveSearch::where($q, 'description', $search, or: true);
                CaseInsensitiveSearch::where($q, 'bed_type', $search, or: true);
                CaseInsensitiveSearch::where($q, 'number', $search, or: true, castToText: true);
                $q->orWhereHas('building', function ($bq) use ($search) {
                    CaseInsensitiveSearch::where($bq, 'name', $search);
                    CaseInsensitiveSearch::where($bq, 'number', $search, or: true, castToText: true);
                });
            });
        }

        $rooms = $roomsQuery->get();

        return view('livewire.admin.rooms-manager', [
            'buildings' => $buildings,
            'rooms' => $rooms,
        ]);
    }
}
