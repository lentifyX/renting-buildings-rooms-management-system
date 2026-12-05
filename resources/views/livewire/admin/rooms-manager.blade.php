<div class="flex flex-col gap-space-lg pb-12">
    <section class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md">
        <div class="flex flex-col gap-1 max-w-2xl">
            <div class="flex items-center gap-space-xs"><span class="w-2 h-2 rounded-full bg-ocean-base"></span><span class="font-label-eyebrow tracking-wider uppercase text-ocean-base font-bold">Property Catalog</span></div>
            <h1 class="font-headline-lg text-navy-base font-bold tracking-tight">Rooms Management</h1>
            <p class="font-body-md text-on-surface-variant leading-relaxed">Configure room units, assign parent buildings, manage base nightly tariffs, capacity, and booking portal visibility (unavailable rooms are hidden from guests).</p>
        </div>
        <button type="button" wire:click="toggleCreatePanel" class="h-11 px-space-lg bg-coral-base hover:bg-coral-dark text-on-primary font-label-pill rounded-full coral-cta-shadow flex items-center gap-2 shrink-0">
            <span class="material-symbols-outlined text-[20px]">add</span><span>Add New Room</span>
        </button>
    </section>

    @if ($toastMessage)
        <div class="rounded-full bg-navy-dark text-on-primary px-5 py-3 flex items-center justify-between shadow-lg">
            <span class="font-body-sm">{{ $toastMessage }}</span>
            <button type="button" wire:click="$set('toastMessage','')" class="text-xs font-bold">×</button>
        </div>
    @endif

    @if ($showCreatePanel)
        <div class="w-full bg-surface-container-lowest rounded-2xl glass-card-shadow p-space-lg border-l-4 border-coral-base border border-offwhite-dark">
            <h2 class="font-headline-sm text-navy-base font-bold mb-4">Add New Room Unit</h2>
            <form wire:submit.prevent="createRoom" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Parent Building *</label>
                    <select wire:model.defer="create_building_id" class="w-full h-11 px-4 bg-surface text-navy-base text-sm rounded-full border border-offwhite-dark">
                        <option value="">Select building</option>
                        @foreach ($buildings as $b)
                            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->number }})</option>
                        @endforeach
                    </select>
                    @error('create_building_id') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Room Number *</label>
                    <input type="number" wire:model.defer="create_number" class="w-full h-11 px-4 bg-surface text-navy-base font-data-mono text-sm rounded-full border border-offwhite-dark">
                    @error('create_number') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Suite Title</label>
                    <input type="text" wire:model.defer="create_name" class="w-full h-11 px-4 bg-surface text-navy-base text-sm rounded-full border border-offwhite-dark">
                    @error('create_name') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Base Rate ($) *</label>
                    <input type="number" step="0.01" wire:model.defer="create_room_price" class="w-full h-11 px-4 bg-surface text-navy-base font-data-mono text-sm rounded-full border border-offwhite-dark">
                    @error('create_room_price') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Floor</label>
                    <input type="number" wire:model.defer="create_floor" class="w-full h-11 px-4 bg-surface text-navy-base font-data-mono text-sm rounded-full border border-offwhite-dark">
                </div>
                <div>
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Max Guests *</label>
                    <input type="number" wire:model.defer="create_people_number" class="w-full h-11 px-4 bg-surface text-navy-base font-data-mono text-sm rounded-full border border-offwhite-dark">
                    @error('create_people_number') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Size (m²)</label>
                    <input type="number" wire:model.defer="create_size_sqm" class="w-full h-11 px-4 bg-surface text-navy-base font-data-mono text-sm rounded-full border border-offwhite-dark">
                </div>
                <div>
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Bed Type</label>
                    <input type="text" wire:model.defer="create_bed_type" class="w-full h-11 px-4 bg-surface text-navy-base text-sm rounded-full border border-offwhite-dark">
                </div>
                <div class="md:col-span-4">
                    <label class="font-label-pill text-xs font-semibold text-navy-base">Description (text)</label>
                    <textarea wire:model.defer="create_description" rows="3" class="w-full px-4 py-2.5 bg-surface text-navy-base text-sm rounded-2xl border border-offwhite-dark"></textarea>
                </div>
                <div class="md:col-span-4 flex items-center gap-2">
                    <input id="create_is_available" type="checkbox" wire:model.defer="create_is_available" class="rounded border-offwhite-dark">
                    <label for="create_is_available" class="font-body-sm text-navy-base">Publish to Guest Portal (Bookable)</label>
                </div>
                <div class="md:col-span-4 flex justify-end gap-2">
                    <button type="button" wire:click="toggleCreatePanel" class="h-10 px-5 rounded-full bg-surface-container text-xs font-bold">Cancel</button>
                    <button type="submit" class="h-10 px-6 rounded-full bg-coral-base text-on-primary text-xs font-bold">Save Room</button>
                </div>
            </form>
        </div>
    @endif

    <div class="w-full bg-surface-container-lowest/85 backdrop-blur-[20px] rounded-2xl glass-card-shadow p-space-md border border-offwhite-dark flex flex-col lg:flex-row items-center justify-between gap-space-md">
        <div class="relative w-full lg:w-96 flex items-center">
            <span class="material-symbols-outlined absolute left-3 text-navy-light text-[18px]">search</span>
            <input wire:model.live.debounce.300ms="search" class="w-full h-10 pl-9 pr-3 rounded-full bg-surface border border-offwhite-dark text-body-sm text-navy-base outline-none focus:border-ocean-base" placeholder="Search by room number, suite title, or building..." type="text">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="setFilterBuilding('all')" class="h-9 px-3.5 rounded-full font-label-pill text-xs font-semibold {{ $filterBuildingId === '' ? 'bg-ocean-base text-on-primary shadow-sm' : 'bg-surface text-navy-base border border-offwhite-dark' }}">All Buildings</button>
            @foreach ($buildings as $b)
                <button type="button" wire:click="setFilterBuilding({{ $b->id }})" class="h-9 px-3.5 rounded-full font-label-pill text-xs font-semibold {{ (string)$filterBuildingId === (string)$b->id ? 'bg-ocean-base text-on-primary shadow-sm' : 'bg-surface text-navy-base border border-offwhite-dark' }}">{{ $b->name }}</button>
            @endforeach
        </div>
    </div>

    <div class="w-full bg-surface-container-lowest/85 backdrop-blur-[20px] rounded-2xl glass-card-shadow border border-offwhite-dark overflow-hidden flex flex-col">
        <div class="hidden md:grid grid-cols-12 px-space-lg py-3 bg-surface-container/60 border-b border-offwhite-dark font-label-eyebrow text-[11px] text-navy-base uppercase">
            <div class="col-span-4">Room</div><div class="col-span-3">Parent Building</div><div class="col-span-2">Base Rate</div><div class="col-span-2">Status / Visibility</div><div class="col-span-1 text-right">Actions</div>
        </div>
        <div class="flex flex-col divide-y divide-offwhite-dark">
            @forelse ($rooms as $room)
                <div class="grid grid-cols-1 md:grid-cols-12 px-space-lg py-3.5 items-center gap-3 hover:bg-surface-container-low">
                    <div class="md:col-span-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-data-mono font-bold text-xs bg-surface-container text-navy-base border border-offwhite-dark">#{{ $room->number }}</div>
                        <div>
                            <div class="font-label-pill text-body-sm font-bold text-navy-base">{{ $room->name ?: 'Room ' . $room->number }}</div>
                            <div class="text-[12px] text-on-surface-variant">Floor {{ $room->floor ?? '—' }} · Max {{ $room->people_number }} Guests · {{ $room->size_sqm ? $room->size_sqm . ' m²' : '—' }}</div>
                        </div>
                    </div>
                    <div class="md:col-span-3 text-navy-base font-medium">{{ $room->building?->name ?? '—' }} ({{ $room->building?->number ?? '—' }})</div>
                    <div class="md:col-span-2 font-bold tabular-nums">${{ number_format((float)$room->room_price, 2) }} <span class="text-[10px] font-normal">/ night</span></div>
                    <div class="md:col-span-2 flex items-center gap-1.5">
                        @if ($room->is_available)
                            <span class="w-2 h-2 rounded-full bg-ocean-base"></span><span class="text-xs font-semibold text-ocean-base">Bookable</span>
                        @else
                            <span class="w-2 h-2 rounded-full bg-coral-base"></span><span class="text-xs font-semibold text-coral-dark">Unavailable</span>
                        @endif
                    </div>
                    <div class="md:col-span-1 flex justify-end gap-2">
                        <button type="button" wire:click="toggleAccordion({{ $room->id }})" class="h-8 px-3 rounded-full font-label-pill text-xs font-semibold bg-surface border border-offwhite-dark text-navy-base">Edit ▾</button>
                    </div>
                </div>

                @if ($expandedRoomId === $room->id)
                    <div class="w-full bg-surface-container-low/70 p-space-md lg:p-space-lg border-l-4 border-ocean-base">
                        <section class="w-full bg-surface-container-lowest rounded-2xl shadow-sm p-space-lg flex flex-col gap-space-md border border-offwhite-dark">
                            <div class="flex items-center justify-between pb-2 border-b border-offwhite-dark">
                                <h2 class="font-headline-sm text-navy-base font-bold">Manage Room / Suite Details (#{{ $room->number }})</h2>
                                <button type="button" wire:click="deleteRoom({{ $room->id }})" class="h-9 px-4 rounded-full border border-coral-base text-coral-dark text-xs font-bold hover:bg-coral-base hover:text-on-primary" onclick="return confirm('Delete this room?')">Delete</button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="font-label-pill text-xs font-semibold">Parent Building *</label>
                                    <select wire:model.defer="edit_building_id" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark text-sm">
                                        @foreach ($buildings as $b)
                                            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->number }})</option>
                                        @endforeach
                                    </select>
                                    @error('edit_building_id') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="font-label-pill text-xs font-semibold">Room Number *</label>
                                    <input type="number" wire:model.defer="edit_number" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark font-data-mono text-sm">
                                    @error('edit_number') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="font-label-pill text-xs font-semibold">Suite Title</label>
                                    <input type="text" wire:model.defer="edit_name" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark text-sm">
                                </div>
                                <div>
                                    <label class="font-label-pill text-xs font-semibold">Floor</label>
                                    <input type="number" wire:model.defer="edit_floor" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark font-data-mono text-sm">
                                </div>
                                <div>
                                    <label class="font-label-pill text-xs font-semibold">Max Guests *</label>
                                    <input type="number" wire:model.defer="edit_people_number" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark font-data-mono text-sm">
                                    @error('edit_people_number') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="font-label-pill text-xs font-semibold">Base Rate ($) *</label>
                                    <input type="number" step="0.01" wire:model.defer="edit_room_price" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark font-data-mono text-sm">
                                    @error('edit_room_price') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="font-label-pill text-xs font-semibold">Size (m²)</label>
                                    <input type="number" wire:model.defer="edit_size_sqm" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark font-data-mono text-sm">
                                </div>
                                <div>
                                    <label class="font-label-pill text-xs font-semibold">Bed Type</label>
                                    <input type="text" wire:model.defer="edit_bed_type" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark text-sm">
                                </div>
                                <div class="md:col-span-3">
                                    <label class="font-label-pill text-xs font-semibold">Description (text)</label>
                                    <textarea wire:model.defer="edit_description" rows="3" class="w-full px-4 py-2.5 bg-surface rounded-2xl border border-offwhite-dark text-sm"></textarea>
                                </div>
                                <div class="md:col-span-3">
                                    <label class="font-label-pill text-xs font-semibold">Image (path/url string)</label>
                                    <input type="text" wire:model.defer="edit_image" class="w-full h-11 px-4 bg-surface rounded-full border border-offwhite-dark text-sm">
                                </div>
                                <div class="md:col-span-3 flex items-center justify-between gap-4 p-3 rounded-2xl bg-offwhite-base border border-offwhite-dark">
                                    <div class="flex flex-col">
                                        <span class="text-xs font-bold text-navy-base">Publish to Guest Portal</span>
                                        <span class="text-[11px] text-navy-light">When off, room is Unavailable (hidden from guest/buyer portals)</span>
                                    </div>
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" wire:model.defer="edit_is_available" class="w-5 h-5 rounded text-ocean-base">
                                        <span class="text-xs font-semibold {{ $edit_is_available ? 'text-ocean-base' : 'text-coral-dark' }}">{{ $edit_is_available ? 'Bookable' : 'Unavailable' }}</span>
                                    </label>
                                </div>
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" wire:click="toggleAccordion({{ $room->id }})" class="h-10 px-5 rounded-full bg-surface-container text-xs font-bold">Cancel</button>
                                <button type="button" wire:click="saveRoom({{ $room->id }})" class="h-10 px-6 rounded-full bg-coral-base text-on-primary text-xs font-bold">Save Configuration</button>
                            </div>
                        </section>
                    </div>
                @endif
            @empty
                <div class="px-space-lg py-10 text-center text-navy-light font-body-sm">No rooms found.</div>
            @endforelse
        </div>
    </div>
</div>
