<div class="flex flex-col w-full gap-8">
    <section class="flex flex-col gap-2 max-w-3xl">
        <p class="font-label-eyebrow text-ocean-base uppercase tracking-widest text-xs">Rooms Catalog</p>
        <h1 class="font-headline-lg text-4xl md:text-5xl text-navy-base font-bold tracking-tight">Find your stay</h1>
        <p class="font-body-md text-on-surface-variant">Browse verified rooms. Unavailable units are hidden. Availability badges show if a room is taken for your selected dates.</p>
    </section>

    @php
        $currency = config('app.currency_symbol', '$');
    @endphp

    <section class="w-full bg-offwhite-light/75 backdrop-blur-xl rounded-2xl border border-offwhite-dark shadow-sm p-6 lg:p-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
            <div class="lg:col-span-2">
                <label class="font-label-pill text-xs text-navy-light uppercase tracking-wider">Search</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Room, building, bed type..." class="mt-1 w-full h-11 px-4 rounded-full bg-surface border border-offwhite-dark text-navy-base text-sm outline-none focus:border-ocean-base">
            </div>
            <div>
                <label class="font-label-pill text-xs text-navy-light uppercase tracking-wider">Building</label>
                <select wire:model.live="buildingId" class="mt-1 w-full h-11 px-4 rounded-full bg-surface border border-offwhite-dark text-navy-base text-sm outline-none focus:border-ocean-base">
                    <option value="all">All buildings</option>
                    @foreach ($buildings as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}{{ $b->number ? ' ('.$b->number.')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-label-pill text-xs text-navy-light uppercase tracking-wider">Check in</label>
                <input type="date" wire:model.live="checkIn" class="mt-1 w-full h-11 px-4 rounded-full bg-surface border border-offwhite-dark text-navy-base text-sm outline-none focus:border-ocean-base">
            </div>
            <div>
                <label class="font-label-pill text-xs text-navy-light uppercase tracking-wider">Check out</label>
                <input type="date" wire:model.live="checkOut" class="mt-1 w-full h-11 px-4 rounded-full bg-surface border border-offwhite-dark text-navy-base text-sm outline-none focus:border-ocean-base">
            </div>
            <div>
                <label class="font-label-pill text-xs text-navy-light uppercase tracking-wider">Guests</label>
                <input type="number" min="1" wire:model.live="guests" placeholder="Any" class="mt-1 w-full h-11 px-4 rounded-full bg-surface border border-offwhite-dark text-navy-base text-sm outline-none focus:border-ocean-base">
            </div>
        </div>
        <div class="flex flex-wrap gap-2 mt-6">
            <button type="button" wire:click="setCategory('all')" class="h-9 px-4 rounded-full text-sm font-medium {{ $category === 'all' ? 'bg-ocean-base text-offwhite-light' : 'bg-surface border border-offwhite-dark text-navy-base hover:border-ocean-base' }}">All Rooms</button>
            <button type="button" wire:click="setCategory('solo')" class="h-9 px-4 rounded-full text-sm font-medium {{ $category === 'solo' ? 'bg-ocean-base text-offwhite-light' : 'bg-surface border border-offwhite-dark text-navy-base hover:border-ocean-base' }}">Solo &amp; Couple</button>
            <button type="button" wire:click="setCategory('family')" class="h-9 px-4 rounded-full text-sm font-medium {{ $category === 'family' ? 'bg-ocean-base text-offwhite-light' : 'bg-surface border border-offwhite-dark text-navy-base hover:border-ocean-base' }}">Family &amp; Suites</button>
        </div>
    </section>

    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @forelse ($rooms as $room)
            @php
                $isFullBooked = false;
                if ($checkIn && $checkOut && in_array($room->id, $unavailableIds, true)) {
                    $isFullBooked = true;
                }
            @endphp
            <div class="bg-offwhite-light rounded-2xl border border-offwhite-dark overflow-hidden shadow-sm flex flex-col">
                <div class="h-48 bg-surface-container flex items-center justify-center">
                    @if ($room->image)
                        <img src="{{ $room->image }}" alt="{{ $room->display_title }}" class="w-full h-full object-cover">
                    @else
                        <span class="material-symbols-outlined text-5xl text-navy-light/50">bed</span>
                    @endif
                </div>
                <div class="p-5 flex flex-col gap-3 flex-grow">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-label-eyebrow text-[10px] text-navy-light uppercase tracking-wider">{{ $room->building?->name ?? 'Building' }}{{ $room->building?->number ? ' #'.$room->building->number : '' }}</p>
                            <h2 class="font-headline-lg text-xl text-navy-base font-bold leading-tight">{{ $room->display_title }}</h2>
                        </div>
                        @if ($checkIn && $checkOut)
                            @if ($isFullBooked)
                                <span class="shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-coral-base/15 text-coral-dark">Full Booked</span>
                            @else
                                <span class="shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-ocean-base/15 text-ocean-dark">Available</span>
                            @endif
                        @endif
                    </div>
                    <p class="text-sm text-on-surface-variant line-clamp-2">{{ $room->description ?: 'Comfortable room designed for a restful stay.' }}</p>
                    <div class="flex flex-wrap gap-3 text-xs text-navy-light">
                        <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">group</span>Up to {{ $room->people_number }} guests</span>
                        @if ($room->size_sqm)<span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">straighten</span>{{ $room->size_sqm }} m²</span>@endif
                        @if ($room->bed_type)<span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">bed</span>{{ $room->bed_type }}</span>@endif
                    </div>
                    <div class="mt-auto pt-3 flex items-center justify-between gap-3 border-t border-offwhite-dark">
                        <div>
                            <span class="font-headline-lg text-lg text-navy-base font-bold">{{ $currency }}{{ number_format((float) $room->room_price, 0) }}</span>
                            <span class="text-xs text-navy-light">/ night</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="openQuickView({{ $room->id }})" class="h-9 px-4 rounded-full border border-offwhite-dark text-navy-base text-sm font-medium hover:border-ocean-base">Quick View</button>
                            <button type="button" wire:click="goToReserve({{ $room->id }})" @if($isFullBooked) disabled @endif class="h-9 px-4 rounded-full text-sm font-medium {{ $isFullBooked ? 'bg-offwhite-dark text-navy-light cursor-not-allowed' : 'bg-coral-base text-offwhite-light hover:bg-coral-dark coral-cta-shadow' }}">Reserve</button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 xl:col-span-3 py-16 text-center text-navy-light">
                <span class="material-symbols-outlined text-5xl block mb-3">search_off</span>
                <p class="font-body-md">No rooms match your filters.</p>
            </div>
        @endforelse
    </section>

    @if ($quickViewRoom)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-navy-base/40" wire:click.self="closeQuickView">
            <div class="bg-offwhite-light rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto border border-offwhite-dark">
                <div class="p-6 flex flex-col gap-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="font-label-eyebrow text-[10px] text-ocean-base uppercase tracking-wider">{{ $quickViewRoom->building?->name }}</p>
                            <h3 class="font-headline-lg text-2xl text-navy-base font-bold">{{ $quickViewRoom->display_title }}</h3>
                        </div>
                        <button type="button" wire:click="closeQuickView" class="w-10 h-10 rounded-full bg-offwhite-base flex items-center justify-center text-navy-base hover:bg-offwhite-dark">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <div class="h-56 rounded-xl bg-surface-container overflow-hidden flex items-center justify-center">
                        @if ($quickViewRoom->image)
                            <img src="{{ $quickViewRoom->image }}" alt="{{ $quickViewRoom->display_title }}" class="w-full h-full object-cover">
                        @else
                            <span class="material-symbols-outlined text-6xl text-navy-light/40">bed</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm text-navy-light">
                        <span>Floor {{ $quickViewRoom->floor ?? '—' }}</span>
                        <span>Max {{ $quickViewRoom->people_number }} guests</span>
                        @if ($quickViewRoom->size_sqm)<span>{{ $quickViewRoom->size_sqm }} m²</span>@endif
                        @if ($quickViewRoom->bed_type)<span>{{ $quickViewRoom->bed_type }}</span>@endif
                    </div>
                    <p class="text-body-md text-on-surface-variant">{{ $quickViewRoom->description ?: 'No description provided.' }}</p>
                    <div class="font-headline-lg text-xl text-navy-base font-bold">{{ $currency }}{{ number_format((float) $quickViewRoom->room_price, 0) }} <span class="text-sm font-normal text-navy-light">/ night</span></div>
                    @if ($relatedRooms->isNotEmpty())
                        <div class="pt-2 border-t border-offwhite-dark">
                            <p class="font-label-eyebrow text-[10px] text-navy-light uppercase tracking-wider mb-3">More in this building</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                @foreach ($relatedRooms as $rr)
                                    <button type="button" wire:click="openQuickView({{ $rr->id }})" class="text-left p-3 rounded-xl border border-offwhite-dark hover:border-ocean-base bg-surface">
                                        <p class="font-medium text-navy-base text-sm">{{ $rr->display_title }}</p>
                                        <p class="text-xs text-navy-light mt-1">{{ $currency }}{{ number_format((float) $rr->room_price, 0) }}/nt</p>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="closeQuickView" class="h-10 px-5 rounded-full border border-offwhite-dark text-navy-base text-sm font-medium">Close</button>
                        <button type="button" wire:click="goToReserve({{ $quickViewRoom->id }})" class="h-10 px-6 rounded-full bg-coral-base text-offwhite-light text-sm font-medium hover:bg-coral-dark coral-cta-shadow">Reserve</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
