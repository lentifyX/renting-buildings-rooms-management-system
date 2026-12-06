<div class="flex flex-col w-full gap-8">
    <div class="max-w-4xl mx-auto w-full flex flex-col gap-8">
        <section class="text-center flex flex-col items-center gap-2">
            <span class="font-label-eyebrow text-label-eyebrow text-ocean-base uppercase tracking-widest">Self-Service Portal</span>
            <h1 class="font-headline-lg text-4xl md:text-5xl text-navy-base tracking-tight font-bold">Check Reservation Status</h1>
            <p class="font-body-md text-navy-light max-w-xl">Enter your 5-character booking code to inspect the reservation status, room assignment, and stay summary.</p>
        </section>

        <section class="rounded-3xl p-6 sm:p-8 bg-offwhite-light/80 backdrop-blur-xl shadow-xl border border-offwhite-light/90 glass-card-shadow">
            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(22rem,0.9fr)] lg:items-center gap-6">
                <div class="min-w-0">
                    <div class="font-label-eyebrow text-label-eyebrow text-ocean-base tracking-widest uppercase">Transaction Filter</div>
                    <h2 class="font-headline-md text-2xl text-navy-base font-bold tracking-tight mt-1">Lookup Reservation</h2>
                    <p class="font-body-sm text-navy-light mt-1">
                        Use the 5-character alphanumeric reference (for example
                        <span class="font-data-mono font-bold text-ocean-base">A7K9M</span>).
                    </p>
                </div>

                <form wire:submit="lookupReservation" class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_auto] items-start sm:items-center gap-3 w-full min-w-0">
                    <div class="relative w-full min-w-0">
                        <label for="booking-code" class="mb-1 block font-label-eyebrow text-[10px] uppercase tracking-wider text-navy-light">Booking code</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-ocean-base text-[20px] pointer-events-none">tag</span>
                            <input
                                id="booking-code"
                                type="text"
                                maxlength="5"
                                size="5"
                                wire:model="bookingCode"
                                autocomplete="off"
                                autocapitalize="characters"
                                aria-describedby="booking-code-help"
                                placeholder="e.g. A7K9M"
                                class="w-full pl-11 pr-4 py-3 rounded-full border border-offwhite-dark bg-offwhite-light/90 text-navy-base font-data-mono text-lg uppercase focus:outline-none focus:border-ocean-base transition-colors shadow-sm"
                            >
                        </div>
                        @error('bookingCode') <p class="mt-2 text-sm text-coral-dark" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled" wire:target="lookupReservation" class="w-full sm:w-auto min-w-max inline-flex items-center justify-center gap-2 font-label-pill text-label-pill text-offwhite-light bg-coral-base hover:bg-coral-dark disabled:opacity-60 px-7 py-3 rounded-full font-bold transition-all shadow-md">
                        <span class="material-symbols-outlined text-[18px]">search</span>
                        <span wire:loading.remove wire:target="lookupReservation">Track Booking</span>
                        <span wire:loading wire:target="lookupReservation">Searching...</span>
                    </button>
                </form>
            </div>
            <p id="booking-code-help" class="mt-3 text-sm text-navy-light">Enter five letters or numbers. The search is not case-sensitive.</p>
        </section>

        @if($reservation)
            <section class="rounded-3xl p-6 sm:p-8 bg-offwhite-light/85 backdrop-blur-xl shadow-xl border border-offwhite-light/90 glass-card-shadow" aria-live="polite">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-offwhite-dark">
                    <div>
                        <span class="font-label-eyebrow text-label-eyebrow text-ocean-base tracking-widest uppercase">Reservation Found</span>
                        <h2 class="font-headline-md text-2xl text-navy-base font-bold tracking-tight mt-1">
                            Booking <span class="font-data-mono text-ocean-base">{{ $reservation->booking_code }}</span>
                        </h2>
                    </div>
                    <span class="inline-flex items-center gap-2 font-label-pill px-4 py-2 rounded-full bg-ocean-base/10 text-ocean-base font-bold border border-ocean-base/15">
                        <span class="w-2 h-2 rounded-full bg-current"></span>{{ $reservation->status?->status ?? 'Unknown' }}
                    </span>
                </div>

                <div class="rounded-2xl bg-offwhite-light/90 border border-offwhite-dark p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-6 mt-6 shadow-sm">
                    <div class="flex flex-col gap-1">
                        <span class="font-label-eyebrow text-navy-light uppercase">Primary Guest</span>
                        <span class="font-headline-sm text-navy-base font-bold">{{ $reservation->guest_name }}</span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span class="font-label-eyebrow text-navy-light uppercase">Accommodation</span>
                        <span class="font-headline-sm text-navy-base font-bold">{{ $reservation->room?->display_title ?? 'Room unavailable' }}</span>
                        <span class="font-body-sm text-navy-light">{{ $reservation->room?->building?->name ?? 'Building unavailable' }} · Room #{{ $reservation->room?->number ?? '—' }}</span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span class="font-label-eyebrow text-navy-light uppercase">Stay Window</span>
                        <span class="font-headline-sm text-navy-base font-bold tabular-nums">
                            {{ $reservation->check_in_date?->format('M d, Y') }} → {{ $reservation->check_out_date?->format('M d, Y') }}
                        </span>
                        <span class="font-body-sm text-navy-light">
                            {{ $reservation->nights }} {{ $reservation->nights === 1 ? 'night' : 'nights' }}
                            @if($reservation->check_in_time) · Check-in {{ \Illuminate\Support\Str::of($reservation->check_in_time)->substr(0, 5) }} @endif
                        </span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span class="font-label-eyebrow text-navy-light uppercase">Total Amount</span>
                        <span class="font-headline-md text-2xl font-bold text-coral-base tabular-nums">{{ \App\Models\Setting::getValue('currency_symbol', '$') }}{{ number_format((float) $reservation->price, 2) }}</span>
                    </div>
                </div>

                <button type="button" wire:click="clearLookup" class="mt-6 font-label-pill text-sm text-navy-light hover:text-navy-base">Clear Search</button>
            </section>
        @elseif($missingCode)
            <section class="rounded-3xl p-8 bg-offwhite-light/85 backdrop-blur-xl shadow-md border border-offwhite-dark text-center flex flex-col items-center gap-2" aria-live="polite">
                <span class="material-symbols-outlined text-[36px] text-coral-base">search_off</span>
                <h3 class="font-headline-sm text-navy-base font-bold">No matching reservation found</h3>
                <p class="font-body-sm text-navy-light">We could not find a reservation matching code <span class="font-data-mono font-bold">{{ $missingCode }}</span>. Check the code and try again.</p>
            </section>
        @endif
    </div>
</div>
