<?php

namespace App\Livewire\Admin;

use App\Models\Building;
use App\Support\CaseInsensitiveSearch;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class BuildingsManager extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';
    public string $number = '';
    public string $city = '';
    public string $address = '';
    public int $floors_count = 1;
    public $latitude = '';
    public $longitude = '';
    public bool $is_active = true;
    public string $description = '';

    public string $search = '';

    public string $toastMessage = '';

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->editingId = null;
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $building = Building::findOrFail($id);
        $this->editingId = $building->id;
        $this->name = (string) $building->name;
        $this->number = (string) $building->number;
        $this->city = (string) ($building->city ?? '');
        $this->address = (string) ($building->address ?? '');
        $this->floors_count = (int) $building->floors_count;
        $this->latitude = $building->latitude !== null ? (string) $building->latitude : '';
        $this->longitude = $building->longitude !== null ? (string) $building->longitude : '';
        $this->is_active = (bool) $building->is_active;
        $this->description = (string) ($building->description ?? '');
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'number' => ['required', 'string', 'max:255', 'unique:buildings,number,' . ($this->editingId ?? 'NULL') . ',id'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'floors_count' => ['required', 'integer', 'min:1'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string'],
        ], [
            'floors_count.min' => 'The floors count must be at least 1.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'number' => $validated['number'],
            'city' => $validated['city'] ?: null,
            'address' => $validated['address'] ?: null,
            'floors_count' => (int) $validated['floors_count'],
            'latitude' => $validated['latitude'] === '' || $validated['latitude'] === null ? null : $validated['latitude'],
            'longitude' => $validated['longitude'] === '' || $validated['longitude'] === null ? null : $validated['longitude'],
            'is_active' => (bool) $validated['is_active'],
            'description' => $validated['description'] ?: null,
        ];

        DB::transaction(function () use ($payload) {
            if ($this->editingId) {
                $building = Building::findOrFail($this->editingId);
                $building->update($payload);
                $this->toastMessage = 'Building updated successfully.';
            } else {
                Building::create($payload);
                $this->toastMessage = 'Building created successfully.';
            }
        });

        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->number = '';
        $this->city = '';
        $this->address = '';
        $this->floors_count = 1;
        $this->latitude = '';
        $this->longitude = '';
        $this->is_active = true;
        $this->description = '';
        $this->resetValidation();
    }

    public function render()
    {
        $query = Building::query()->withCount('rooms')->orderBy('name');

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                CaseInsensitiveSearch::where($q, 'name', $search);
                CaseInsensitiveSearch::where($q, 'number', $search, or: true);
                CaseInsensitiveSearch::where($q, 'city', $search, or: true);
                CaseInsensitiveSearch::where($q, 'address', $search, or: true);
            });
        }

        $buildings = $query->get();

        return view('livewire.admin.buildings-manager', [
            'buildings' => $buildings,
        ]);
    }
}
