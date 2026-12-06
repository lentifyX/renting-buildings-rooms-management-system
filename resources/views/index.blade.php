@component('layouts.guest')
    @php
        $buildingImages = [
            'images/home-page/hero-section.jpg',
            'images/home-page/slider/R.jpeg',
            'images/home-page/slider/OIP.jpeg',
        ];
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $dayAfter = now()->addDays(3)->toDateString();
        $currency = $currency ?? '$';
        $defaultCheckIn = $defaultCheckIn ?? '14:00';
        $activeBuildings = $activeBuildings ?? 0;
        $readyRooms = $readyRooms ?? 0;
        $startingRate = $startingRate ?? null;
        $buildings = $buildings ?? collect();
        $featuredRooms = $featuredRooms ?? collect();
    @endphp

    <div class="flex flex-col w-full">
        <!-- SECTION 1: HERO VIEWPORT -->
        <section class="relative w-full pt-8 pb-12">
            <div class="w-full rounded-xl bg-offwhite-light/75 backdrop-blur-xl shadow-xl p-6 lg:p-12 relative overflow-hidden border border-offwhite-light/90 glass-card-shadow">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-center">
                    <div class="lg:col-span-7 flex flex-col items-start gap-y-6">
                        <div class="flex flex-col gap-1">
                            <h1 class="font-display-hero text-display-hero-mobile sm:text-display-hero text-navy-base tracking-tight leading-none">Curated Spaces.</h1>
                            <span class="font-display-hero text-display-hero-mobile sm:text-display-hero text-ocean-base tracking-tight leading-none">Effortless Stays.</span>
                        </div>

                        <p class="font-body-lg text-body-lg text-navy-light max-w-xl">
                            Refined building &amp; room stays designed for effortless comfort. Browse verified building suites, check live room availability, and confirm your stay in seconds.
                        </p>

                        <div class="flex flex-wrap items-center gap-space-md pt-2">
                            <a href="{{ url('/rooms') }}" class="inline-flex items-center justify-center font-label-pill text-label-pill h-12 px-8 rounded-full bg-coral-base text-offwhite-light hover:bg-coral-dark transition-colors shadow-sm coral-cta-shadow">
                                Explore Available Rooms
                                <span class="material-symbols-outlined ml-2 text-[18px]">arrow_forward</span>
                            </a>
                            <a href="{{ url('/booking') }}" class="inline-flex items-center justify-center font-label-pill text-label-pill h-12 px-6 rounded-full bg-offwhite-light/80 text-navy-base hover:bg-surface-container-high transition-colors shadow-sm border border-offwhite-dark">
                                <span class="material-symbols-outlined mr-2 text-[18px]">calendar_today</span>
                                Track Reservation
                            </a>
                        </div>

                        <div class="grid grid-cols-3 gap-3 w-full max-w-lg pt-4">
                            <div class="p-3.5 rounded-lg bg-surface-container-lowest/80 backdrop-blur-md flex flex-col shadow-sm border border-offwhite-light">
                                <span class="font-headline-sm text-headline-sm text-navy-base tabular-nums">{{ $activeBuildings }}</span>
                                <span class="font-label-eyebrow text-label-eyebrow text-navy-light uppercase mt-0.5">Active Buildings</span>
                            </div>
                            <div class="p-3.5 rounded-lg bg-surface-container-lowest/80 backdrop-blur-md flex flex-col shadow-sm border border-offwhite-light">
                                <span class="font-headline-sm text-headline-sm text-ocean-base tabular-nums">{{ $readyRooms }}</span>
                                <span class="font-label-eyebrow text-label-eyebrow text-navy-light uppercase mt-0.5">Ready Suites</span>
                            </div>
                            <div class="p-3.5 rounded-lg bg-surface-container-lowest/80 backdrop-blur-md flex flex-col shadow-sm border border-offwhite-light">
                                <div class="flex items-baseline gap-1">
                                    <span class="font-headline-sm text-headline-sm text-navy-base tabular-nums">{{ $startingRate !== null ? $currency . number_format((float) $startingRate, 0) : '—' }}</span>
                                    <span class="font-body-sm text-body-sm text-navy-light">/nt</span>
                                </div>
                                <span class="font-label-eyebrow text-label-eyebrow text-navy-light uppercase mt-0.5">Starting Rate</span>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5 relative w-full">
                        <div class="relative w-full h-[420px] lg:h-[500px] rounded-lg overflow-hidden shadow-xl bg-surface-container-high">
                            <img class="w-full h-full object-cover" alt="Featured Blue Rent Building Suite" src="{{ asset('images/home-page/hero-section.jpg') }}">
                            <div class="absolute bottom-4 left-4 right-4 p-4 rounded-lg bg-offwhite-light/85 backdrop-blur-xl shadow-lg flex flex-col gap-2 border border-offwhite-light">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-label-pill text-label-pill text-navy-base flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-ocean-base text-[18px]">verified</span>
                                        Direct Booking Guarantee
                                    </span>
                                    <span class="px-2.5 py-1 rounded-full bg-ocean-base text-offwhite-light font-label-eyebrow">Check-in {{ $defaultCheckIn }}</span>
                                </div>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">
                                    Transparent nightly rates with real-time availability and direct confirmation.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: FLOATING INTERACTIVE SEARCH CAPSULE -->
            <div class="relative -mt-8 mx-auto w-full max-w-6xl z-20 px-2 sm:px-4">
                <form action="{{ url('/rooms') }}" method="GET" class="w-full rounded-2xl lg:rounded-full bg-offwhite-light/90 backdrop-blur-xl shadow-xl p-3 lg:p-2.5 flex flex-col lg:flex-row items-center gap-2.5 border border-offwhite-light">
                    <div class="w-full lg:flex-1 flex items-center gap-2 px-4 py-2.5 rounded-full bg-surface-container-low focus-within:bg-offwhite-light transition-colors">
                        <span class="material-symbols-outlined text-ocean-base text-[20px]">search</span>
                        <div class="flex flex-col w-full min-w-0">
                            <label class="font-label-eyebrow text-label-eyebrow text-navy-light uppercase" for="hero-search-query">Location</label>
                            <input class="w-full bg-transparent font-body-sm text-body-sm text-navy-base placeholder:text-navy-light/60 focus:outline-none" id="hero-search-query" name="search" placeholder="Room or District..." type="text">
                        </div>
                    </div>

                    <div class="w-full lg:w-44 flex items-center gap-2 px-4 py-2.5 rounded-full bg-surface-container-low focus-within:bg-offwhite-light transition-colors">
                        <span class="material-symbols-outlined text-ocean-base text-[20px]">calendar_today</span>
                        <div class="flex flex-col w-full min-w-0">
                            <label class="font-label-eyebrow text-label-eyebrow text-navy-light uppercase" for="hero-check-in">Check-In</label>
                            <input class="w-full bg-transparent font-data-mono text-data-mono text-navy-base focus:outline-none" id="hero-check-in" name="check_in" type="date" value="{{ $tomorrow }}">
                        </div>
                    </div>

                    <div class="w-full lg:w-44 flex items-center gap-2 px-4 py-2.5 rounded-full bg-surface-container-low focus-within:bg-offwhite-light transition-colors">
                        <span class="material-symbols-outlined text-ocean-base text-[20px]">event</span>
                        <div class="flex flex-col w-full min-w-0">
                            <label class="font-label-eyebrow text-label-eyebrow text-navy-light uppercase" for="hero-check-out">Check-Out</label>
                            <input class="w-full bg-transparent font-data-mono text-data-mono text-navy-base focus:outline-none" id="hero-check-out" name="check_out" type="date" value="{{ $dayAfter }}">
                        </div>
                    </div>

                    <div class="w-full lg:w-36 flex items-center gap-2 px-4 py-2.5 rounded-full bg-surface-container-low focus-within:bg-offwhite-light transition-colors">
                        <span class="material-symbols-outlined text-ocean-base text-[20px]">group</span>
                        <div class="flex flex-col w-full min-w-0">
                            <label class="font-label-eyebrow text-label-eyebrow text-navy-light uppercase" for="hero-guests">Guests</label>
                            <select class="w-full bg-transparent font-body-sm text-body-sm text-navy-base focus:outline-none cursor-pointer" id="hero-guests" name="guests">
                                <option value="1">1 Guest</option>
                                <option value="2" selected>2 Guests</option>
                                <option value="3">3 Guests</option>
                                <option value="4">4+ Guests</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 w-full lg:w-auto justify-end pt-1 lg:pt-0">
                        <button class="h-11 px-4 rounded-full bg-surface-container hover:bg-surface-container-high text-navy-base font-label-pill text-label-pill transition-colors flex items-center justify-center" title="Reset Filters" type="reset">
                            <span class="material-symbols-outlined text-[18px]">restart_alt</span>
                        </button>
                        <button class="w-full lg:w-auto h-11 px-6 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-label-pill transition-colors flex items-center justify-center gap-2 shadow-sm whitespace-nowrap coral-cta-shadow" type="submit">
                            <span class="material-symbols-outlined text-[18px]">travel_explore</span>
                            <span>Search Rooms</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- SECTION 3: ARCHITECTURAL BUILDINGS PORTFOLIO -->
        <section id="buildings" class="w-full py-12 flex flex-col gap-y-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-coral-base"></span>
                        <span class="font-label-eyebrow text-label-eyebrow text-coral-base uppercase tracking-wider">OUR PROPERTIES</span>
                    </div>
                    <h2 class="font-headline-lg text-headline-lg text-navy-base">Architectural Buildings Portfolio</h2>
                    <p class="font-body-md text-body-md text-navy-light max-w-2xl">Curated destinations designed for seamless extended stays and boutique hospitality.</p>
                </div>
                <a href="{{ url('/rooms') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-offwhite-light/85 border border-offwhite-dark text-navy-base font-label-pill hover:border-ocean-base hover:text-ocean-base transition-colors self-start md:self-end">
                    <span>View All Rooms</span>
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($buildings as $index => $building)
                    @php $img = $buildingImages[$index % count($buildingImages)]; @endphp
                    <article class="rounded-xl bg-offwhite-light/80 backdrop-blur-xl p-4 flex flex-col gap-4 shadow-md border border-offwhite-light transition-transform duration-300 hover:-translate-y-1">
                        <div class="relative w-full h-56 rounded-lg overflow-hidden bg-surface-container-high">
                            <img class="w-full h-full object-cover" alt="{{ $building->name }}" src="{{ asset($img) }}">
                            <div class="absolute top-3 left-3"><span class="px-3 py-1 rounded-full bg-navy-base/85 text-offwhite-light font-label-pill text-label-pill backdrop-blur-md">{{ $building->name }}</span></div>
                            <div class="absolute top-3 right-3"><span class="px-2.5 py-1 rounded-full bg-offwhite-light/90 text-ocean-base font-data-mono text-[11px] font-bold">{{ $building->number }}</span></div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-headline-sm text-headline-sm text-navy-base">{{ $building->name }}</h3>
                                <span class="px-2.5 py-1 rounded-full bg-ocean-base/10 text-ocean-base font-label-pill text-xs">{{ $building->available_rooms_count }} Rooms</span>
                            </div>
                            <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">{{ $building->description ?: 'A refined Blue Rent property designed for comfortable stays.' }}</p>
                        </div>
                        <div class="flex items-center justify-between pt-3 mt-auto bg-surface-container-low/60 p-3 rounded-lg">
                            <span class="font-body-sm text-body-sm text-navy-light font-label-pill">{{ $building->city ?: 'Blue Rent District' }} • {{ $building->floors_count }} Floors</span>
                            <a class="font-label-pill text-label-pill text-ocean-base hover:text-ocean-dark flex items-center gap-1 transition-colors" href="{{ url('/rooms?building_id=' . $building->id) }}">
                                <span>Details</span><span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-2 lg:col-span-3 rounded-xl bg-offwhite-light/80 border border-offwhite-dark p-8 text-center text-navy-light font-body-md">No active buildings available yet.</div>
                @endforelse
            </div>
        </section>

        <!-- SECTION 4: FEATURED ROOMS PREVIEW -->
        <section class="w-full py-8 flex flex-col gap-y-6">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-ocean-base"></span>
                        <span class="font-label-eyebrow text-label-eyebrow text-ocean-base uppercase tracking-wider">READY TO BOOK</span>
                    </div>
                    <h2 class="font-headline-lg text-headline-lg text-navy-base">Featured Rooms &amp; Suites</h2>
                </div>
                <a href="{{ url('/rooms') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-ocean-base text-offwhite-light font-label-pill hover:bg-ocean-dark transition-colors">
                    <span>Open Full Catalog</span><span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($featuredRooms as $room)
                    @php
                        $isBookedToday = \Illuminate\Support\Facades\Schema::hasTable('reservations')
                            ? $room->reservations()
                                ->whereHas('status', fn($q) => $q->where('status', '!=', 'Cancelled'))
                                ->whereDate('check_in_date', '<=', $today)
                                ->whereDate('check_out_date', '>', $today)
                                ->exists()
                            : false;
                        $roomImage = $room->image ? asset($room->image) : asset($buildingImages[0]);
                    @endphp
                    <article class="group rounded-3xl bg-offwhite-light/75 backdrop-blur-xl shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden border border-offwhite-light glass-card-shadow">
                        <div class="relative h-56 w-full p-3 pb-0">
                            <div class="relative w-full h-full rounded-2xl overflow-hidden bg-surface-container">
                                <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" alt="{{ $room->name }}" src="{{ $roomImage }}">
                                <div class="absolute top-3 left-3 px-3 py-1 rounded-full bg-navy-base/85 backdrop-blur-md text-offwhite-light font-label-pill text-[12px]">{{ $room->building?->name ?? 'Blue Rent' }}</div>
                                @if($isBookedToday)
                                    <div class="absolute top-3 right-3 px-3 py-1 rounded-full bg-coral-base shadow-sm flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-offwhite-light"></span><span class="font-label-pill text-label-pill text-offwhite-light">Full Booked</span></div>
                                @else
                                    <div class="absolute top-3 right-3 px-3 py-1 rounded-full bg-ocean-base shadow-sm flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-offwhite-light"></span><span class="font-label-pill text-label-pill text-offwhite-light">Available</span></div>
                                @endif
                                <div class="absolute bottom-3 left-3 px-3 py-1.5 rounded-full bg-offwhite-light/90 backdrop-blur-md shadow-sm flex items-center gap-1.5">
                                    <span class="font-body-sm text-body-sm text-navy-light">From</span><span class="font-headline-sm text-headline-sm text-navy-base font-bold tabular-nums">{{ $currency }}{{ number_format((float) $room->room_price, 0) }}</span><span class="font-body-sm text-body-sm text-navy-light">/ night</span>
                                </div>
                            </div>
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-headline-sm text-headline-sm text-navy-base font-bold">{{ $room->name }}</h3>
                                    <span class="px-2.5 py-1 rounded-full bg-offwhite-base text-navy-base font-data-mono text-[11px] font-bold shrink-0">#{{ $room->number }}</span>
                                </div>
                                <p class="font-body-sm text-body-sm text-navy-light mt-0.5">{{ $room->building?->name ?? 'Blue Rent' }} • Floor {{ $room->floor }} • {{ $room->people_number }} guests</p>
                            </div>
                            <div class="grid grid-cols-2 gap-2 mt-5 pt-4 bg-surface-container/30 -mx-5 -mb-5 p-5">
                                <a href="{{ url('/rooms?room=' . $room->id) }}" class="w-full h-11 rounded-full bg-offwhite-light/90 hover:bg-offwhite-light text-navy-base font-label-pill text-label-pill shadow-sm transition-all flex items-center justify-center gap-1.5 border border-offwhite-dark/60"><span class="material-symbols-outlined text-[18px]">visibility</span>Quick View</a>
                                @if($isBookedToday)
                                    <a href="{{ url('/rooms?room=' . $room->id) }}" class="w-full h-11 rounded-full font-label-pill text-label-pill font-bold shadow-sm flex items-center justify-center gap-1.5 bg-surface-container-high text-on-surface-variant/50 border border-offwhite-dark/60"><span>View</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
                                @else
                                    <a href="{{ url('/reserve?room=' . $room->id) }}" class="w-full h-11 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-label-pill font-bold shadow-sm transition-all flex items-center justify-center gap-1.5"><span>Reserve</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-2 lg:col-span-3 rounded-xl bg-offwhite-light/80 border border-offwhite-dark p-8 text-center text-navy-light font-body-md">No rooms available yet.</div>
                @endforelse
            </div>
        </section>
    </div>
@endcomponent
