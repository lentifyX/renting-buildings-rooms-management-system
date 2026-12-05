<div class="flex flex-col gap-space-lg pb-12">
    <section class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-ocean-base"></span><span class="font-label-eyebrow uppercase text-ocean-base tracking-wider">PROPERTY CATALOG</span></div>
            <h1 class="font-headline-lg text-navy-base font-bold tracking-tight">Buildings Management</h1>
            <p class="font-body-md text-navy-light max-w-2xl">Manage physical properties, structural floors, GPS coordinates, and public portal visibility.</p>
        </div>
        <button type="button" wire:click="openCreateModal" class="h-11 px-space-lg bg-coral-base hover:bg-coral-dark text-on-primary font-label-pill rounded-full coral-cta-shadow flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]">domain_add</span><span>Add New Building</span>
        </button>
    </section>

    @if ($toastMessage)
        <div class="rounded-full bg-navy-dark text-on-primary px-5 py-3 flex items-center justify-between shadow-lg">
            <span class="font-body-sm">{{ $toastMessage }}</span>
            <button type="button" wire:click="$set('toastMessage','')" class="text-xs font-bold">×</button>
        </div>
    @endif

    <div class="w-full rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark glass-card-shadow overflow-hidden">
        <div class="p-4 border-b border-offwhite-dark flex flex-col sm:flex-row sm:items-center gap-3 sm:justify-between">
            <div class="font-label-eyebrow text-navy-light uppercase text-[11px]">Directory</div>
            <div class="w-full sm:w-80">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name, code, city, address..." class="w-full px-4 py-2.5 rounded-full border border-offwhite-dark bg-offwhite-base text-sm focus:outline-none focus:ring-2 focus:ring-ocean-base/20">
            </div>
        </div>
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low/60 text-navy-light font-label-eyebrow text-[11px] uppercase border-b border-offwhite-dark">
                        <th class="py-3.5 px-4 font-bold">Property Code &amp; Name</th>
                        <th class="py-3.5 px-4 font-bold">District &amp; Street</th>
                        <th class="py-3.5 px-4 font-bold">Coordinates</th>
                        <th class="py-3.5 px-4 font-bold">Capacity</th>
                        <th class="py-3.5 px-4 font-bold">Status</th>
                        <th class="py-3.5 px-4 font-bold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-offwhite-dark/60 font-body-sm">
                    @forelse ($buildings as $b)
                        <tr class="hover:bg-ocean-base/5">
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-offwhite-base border border-offwhite-dark flex items-center justify-center text-ocean-base"><span class="material-symbols-outlined text-[22px]">domain</span></div>
                                    <div>
                                        <span class="px-2 py-0.5 rounded-full bg-ocean-base text-on-primary font-data-mono font-bold text-[10px]">{{ $b->number }}</span>
                                        <div class="font-headline-sm text-[15px] font-bold text-navy-base mt-0.5">{{ $b->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4"><div class="font-medium text-navy-base">{{ $b->city ?: '—' }}</div><div class="text-[12px] text-navy-light">{{ $b->address ?: '—' }}</div></td>
                            <td class="py-4 px-4 font-data-mono text-[12px] text-ocean-base">
                                @if ($b->latitude !== null && $b->longitude !== null)
                                    {{ rtrim(rtrim(number_format((float)$b->latitude, 7, '.', ''), '0'), '.') }}, {{ rtrim(rtrim(number_format((float)$b->longitude, 7, '.', ''), '0'), '.') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-4 px-4"><div class="font-bold text-navy-base">{{ (int)($b->rooms_count ?? 0) }} Rooms</div><div class="text-[11px] text-navy-light">{{ (int)$b->floors_count }} Floors</div></td>
                            <td class="py-4 px-4">
                                @if ($b->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-ocean-base text-on-primary font-label-pill text-[11px]">Public</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container-low text-navy-light border border-offwhite-dark font-label-pill text-[11px]">Hidden</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right">
                                <button type="button" wire:click="openEditModal({{ $b->id }})" class="w-8 h-8 rounded-full bg-offwhite-base border border-offwhite-dark text-navy-base hover:bg-ocean-base hover:text-on-primary inline-flex items-center justify-center"><span class="material-symbols-outlined text-[16px]">edit</span></button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-4 text-center text-navy-light font-body-sm">No buildings found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-dark/55 backdrop-blur-md" wire:click.self="closeModal">
            <div class="w-full max-w-3xl rounded-[24px] overflow-hidden flex flex-col bg-offwhite-light border border-offwhite-light glass-modal-shadow">
                <div class="px-8 pt-7 pb-5 border-b border-offwhite-dark flex items-start justify-between">
                    <div><span class="font-label-eyebrow text-ocean-base uppercase">PROPERTY REGISTRY</span><h2 class="font-headline-md text-navy-base font-bold mt-1">{{ $editingId ? 'Edit Building' : 'Add Building' }}</h2></div>
                    <button type="button" wire:click="closeModal" class="w-9 h-9 rounded-full bg-surface-container-low border border-offwhite-dark text-navy-base flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
                </div>
                <form wire:submit.prevent="save" class="p-8 flex flex-col gap-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="font-label-pill text-navy-base text-xs font-semibold">Building Name *</label>
                            <input type="text" wire:model.defer="name" class="w-full px-4 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base text-sm">
                            @error('name') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="font-label-pill text-navy-base text-xs font-semibold">Building Code (number) *</label>
                            <input type="text" wire:model.defer="number" class="w-full px-4 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-data-mono text-sm">
                            @error('number') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="font-label-pill text-navy-base text-xs font-semibold">District / City Zone</label>
                            <input type="text" wire:model.defer="city" class="w-full px-4 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base text-sm">
                        </div>
                        <div>
                            <label class="font-label-pill text-navy-base text-xs font-semibold">Total Floors *</label>
                            <input type="number" wire:model.defer="floors_count" min="1" class="w-full px-4 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-data-mono text-sm">
                            @error('floors_count') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="font-label-pill text-navy-base text-xs font-semibold">Street Address</label>
                        <input type="text" wire:model.defer="address" class="w-full px-4 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base text-sm">
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="font-label-pill text-navy-base text-xs font-semibold">Latitude (-90..90)</label>
                            <input type="text" wire:model.defer="latitude" class="w-full px-4 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-data-mono text-sm">
                            @error('latitude') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="font-label-pill text-navy-base text-xs font-semibold">Longitude (-180..180)</label>
                            <input type="text" wire:model.defer="longitude" class="w-full px-4 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-data-mono text-sm">
                            @error('longitude') <div class="text-coral-base text-xs mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="is_active" type="checkbox" wire:model.defer="is_active" class="rounded border-offwhite-dark">
                        <label for="is_active" class="font-body-sm text-navy-base">Publish to Guest Portal (is_active)</label>
                    </div>
                    <div>
                        <label class="font-label-pill text-navy-base text-xs font-semibold">Description</label>
                        <textarea wire:model.defer="description" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-offwhite-dark">
                        <button type="button" wire:click="closeModal" class="px-5 py-2.5 rounded-full border border-offwhite-dark text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-coral-base text-offwhite-light text-xs font-bold coral-cta-shadow">Save Building</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
