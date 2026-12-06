<div class="flex flex-col w-full gap-space-lg">
    @if($reservation)
        <section class="rounded-3xl p-6 md:p-8 bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-light glass-card-shadow">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-offwhite-dark">
                <div class="flex items-center gap-4">
                    <div class="rounded-2xl w-12 h-12 flex items-center justify-center bg-ocean-base text-offwhite-light shrink-0">
                        <span class="material-symbols-outlined text-[26px]">check</span>
                    </div>
                    <div>
                        <span class="font-label-eyebrow text-label-eyebrow text-ocean-base tracking-widest uppercase">Reservation Submitted</span>
                        <h1 class="font-headline-lg text-navy-base font-bold tracking-tight mt-1">
                            Booking <span class="font-data-mono text-ocean-base">{{ $reservation->booking_code }}</span>
                        </h1>
                    </div>
                </div>
                <span class="px-4 py-1.5 rounded-full bg-coral-base/15 text-coral-dark font-label-pill font-bold">
                    {{ $reservation->status?->status ?? 'Pending' }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 py-6">
                <div class="rounded-2xl bg-offwhite-base/80 border border-offwhite-dark/60 p-4">
                    <span class="font-label-eyebrow text-[10px] uppercase text-navy-light">Guest</span>
                    <p class="mt-1 font-semibold text-navy-base">{{ $reservation->guest_name }}</p>
                    <p class="text-sm text-navy-light">{{ $reservation->guest_email }}</p>
                </div>
                <div class="rounded-2xl bg-offwhite-base/80 border border-offwhite-dark/60 p-4">
                    <span class="font-label-eyebrow text-[10px] uppercase text-navy-light">Room</span>
                    <p class="mt-1 font-semibold text-navy-base">{{ $reservation->room?->display_title }}</p>
                    <p class="text-sm text-navy-light">{{ $reservation->room?->building?->name }} · #{{ $reservation->room?->number }}</p>
                </div>
                <div class="rounded-2xl bg-offwhite-base/80 border border-offwhite-dark/60 p-4">
                    <span class="font-label-eyebrow text-[10px] uppercase text-navy-light">Stay Period</span>
                    <p class="mt-1 font-semibold text-navy-base">{{ $reservation->check_in_date->format('M d, Y') }} – {{ $reservation->check_out_date->format('M d, Y') }}</p>
                    <p class="text-sm text-navy-light">{{ $reservation->nights }} {{ $reservation->nights === 1 ? 'night' : 'nights' }} · {{ $reservation->guests_count }} {{ $reservation->guests_count === 1 ? 'guest' : 'guests' }}</p>
                </div>
                <div class="rounded-2xl bg-offwhite-base/80 border border-offwhite-dark/60 p-4">
                    <span class="font-label-eyebrow text-[10px] uppercase text-navy-light">Estimated Total</span>
                    <p class="mt-1 font-headline-lg text-xl font-bold text-navy-base">{{ $currency }}{{ number_format((float) $reservation->price, 2) }}</p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <button type="button" wire:click="makeAnotherReservation" class="inline-flex justify-center items-center gap-2 rounded-full px-5 py-3 bg-coral-base text-offwhite-light font-semibold hover:bg-coral-dark coral-cta-shadow">
                    <span class="material-symbols-outlined text-[18px]">add</span>Make Another Reservation
                </button>
            </div>
        </section>
    @else
        <section class="flex flex-col gap-2 max-w-3xl">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-coral-base"></span>
                <span class="font-label-eyebrow text-label-eyebrow text-coral-base uppercase tracking-wider">Direct Checkout</span>
            </div>
            <h1 class="font-headline-lg text-4xl md:text-5xl text-navy-base font-bold tracking-tight">Reserve Your Stay</h1>
            <p class="font-body-md text-navy-light">Choose an available room, confirm your dates, and receive a booking code with real-time double-booking protection.</p>
        </section>

        @if($rooms->isEmpty())
            <section class="rounded-3xl p-8 text-center bg-offwhite-light/85 border border-offwhite-light glass-card-shadow">
                <span class="material-symbols-outlined text-5xl text-navy-light">bed</span>
                <h2 class="mt-3 font-headline-lg text-2xl text-navy-base font-bold">No rooms available to book</h2>
                <p class="mt-2 text-navy-light">Please check back later or browse the room catalog.</p>
                <a href="{{ route('rooms') }}" class="inline-flex mt-5 px-5 py-3 rounded-full bg-ocean-base text-offwhite-light font-semibold">Browse Rooms</a>
            </section>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
                <section class="lg:col-span-7">
                    <form wire:submit="submitReservation" class="bg-offwhite-light/85 backdrop-blur-xl rounded-3xl p-5 md:p-8 glass-card-shadow border border-offwhite-light flex flex-col gap-space-lg">
                        <div class="flex flex-col gap-space-xs">
                            <span class="font-label-eyebrow text-label-eyebrow text-coral-base uppercase tracking-wider">Instant Reservation</span>
                            <h2 class="font-headline-lg text-2xl md:text-3xl text-navy-base font-bold tracking-tight">Complete Your Stay Details</h2>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="reserve-room" class="font-label-eyebrow text-label-eyebrow uppercase text-navy-base">Selected Room</label>
                            <div class="rounded-2xl bg-offwhite-light/95 px-4 py-3 flex items-center gap-3 border border-offwhite-dark/60">
                                <span class="w-10 h-10 rounded-full bg-ocean-base/10 flex items-center justify-center text-ocean-base shrink-0">
                                    <span class="material-symbols-outlined">bed</span>
                                </span>
                                <select id="reserve-room" wire:model.live="room_id" class="w-full bg-transparent font-semibold text-navy-base focus:outline-none">
                                    @foreach($rooms as $room)
                                        <option value="{{ $room->id }}">{{ $room->building->name }} — {{ $room->display_title }} (#{{ $room->number }} · Max {{ $room->people_number }} guests · {{ $currency }}{{ number_format((float) $room->room_price, 2) }}/night)</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('room_id') <p class="text-sm text-coral-dark">{{ $message }}</p> @enderror
                        </div>

                        @if($selectedRoom)
                            <div class="rounded-2xl bg-offwhite-base/80 border border-offwhite-dark/60 p-4 flex gap-4 items-center">
                                <div class="w-16 h-16 shrink-0 rounded-xl bg-ocean-base/10 flex items-center justify-center text-ocean-base overflow-hidden">
                                    @if($selectedRoom->image)
                                        <img src="{{ asset($selectedRoom->image) }}" alt="{{ $selectedRoom->display_title }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="material-symbols-outlined text-3xl">bed</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs uppercase tracking-wider text-navy-light">{{ $selectedRoom->building->name }} · Room #{{ $selectedRoom->number }}</p>
                                    <h3 class="font-bold text-navy-base truncate">{{ $selectedRoom->display_title }}</h3>
                                    <p class="text-sm text-navy-light">{{ $selectedRoom->people_number }} guests max · {{ $selectedRoom->size_sqm ?: '—' }} m² · {{ $selectedRoom->bed_type ?: 'Room' }}</p>
                                </div>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="rounded-2xl bg-offwhite-light/90 p-4 border border-offwhite-dark/60 flex flex-col gap-2">
                                <label for="reserve-check-in" class="font-label-eyebrow text-[10px] uppercase tracking-wider text-navy-light">Check-in Date</label>
                                <input id="reserve-check-in" type="date" min="{{ $today }}" wire:model.live="check_in_date" class="w-full bg-transparent font-data-mono text-sm text-navy-base focus:outline-none">
                                @error('check_in_date') <p class="text-xs text-coral-dark">{{ $message }}</p> @enderror
                            </div>
                            <div class="rounded-2xl bg-offwhite-light/90 p-4 border border-offwhite-dark/60 flex flex-col gap-2">
                                <label for="reserve-check-out" class="font-label-eyebrow text-[10px] uppercase tracking-wider text-navy-light">Check-out Date</label>
                                <input id="reserve-check-out" type="date" min="{{ $check_in_date ?: $today }}" wire:model.live="check_out_date" class="w-full bg-transparent font-data-mono text-sm text-navy-base focus:outline-none">
                                @error('check_out_date') <p class="text-xs text-coral-dark">{{ $message }}</p> @enderror
                            </div>
                            <div class="rounded-2xl bg-offwhite-light/90 p-4 border border-offwhite-dark/60 flex flex-col gap-2">
                                <label for="reserve-check-time" class="font-label-eyebrow text-[10px] uppercase tracking-wider text-navy-light">Arrival Time</label>
                                <input id="reserve-check-time" type="time" wire:model="check_in_time" class="w-full bg-transparent font-data-mono text-sm text-navy-base focus:outline-none">
                                @error('check_in_time') <p class="text-xs text-coral-dark">{{ $message }}</p> @enderror
                            </div>
                            <div class="rounded-2xl bg-offwhite-light/90 p-4 border border-offwhite-dark/60 flex flex-col gap-2">
                                <label for="reserve-guests" class="font-label-eyebrow text-[10px] uppercase tracking-wider text-navy-light">Guests</label>
                                <input id="reserve-guests" type="number" min="1" max="{{ $selectedRoom?->people_number }}" wire:model.live="guests_count" class="w-full bg-transparent font-semibold text-navy-base focus:outline-none">
                                @error('guests_count') <p class="text-xs text-coral-dark">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @if($isAvailableForDates === false)
                            <div role="alert" class="rounded-2xl bg-coral-base px-4 py-3 text-white font-semibold">
                                These dates conflict with an existing reservation. Choose other dates or another room.
                            </div>
                        @endif

                        <div class="flex flex-col gap-space-sm">
                            <label class="font-label-eyebrow text-label-eyebrow uppercase text-navy-base">Guest Contact Profile</label>
                            <div>
                                <label for="reserve-name" class="sr-only">Full Name</label>
                                <input id="reserve-name" type="text" wire:model="guest_name" placeholder="Full name" autocomplete="name" class="w-full rounded-2xl bg-offwhite-light/90 p-4 border border-offwhite-dark/60 text-navy-base focus:border-ocean-base focus:outline-none">
                                @error('guest_name') <p class="mt-1 text-xs text-coral-dark">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="reserve-email" class="sr-only">Email Address</label>
                                <input id="reserve-email" type="email" wire:model="guest_email" placeholder="Email address" autocomplete="email" class="w-full rounded-2xl bg-offwhite-light/90 p-4 border border-offwhite-dark/60 text-navy-base focus:border-ocean-base focus:outline-none">
                                @error('guest_email') <p class="mt-1 text-xs text-coral-dark">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="reserve-phone" class="sr-only">Phone (Optional)</label>
                                <input id="reserve-phone" type="tel" wire:model="guest_phone" placeholder="Phone (optional)" autocomplete="tel" class="w-full rounded-2xl bg-offwhite-light/90 p-4 border border-offwhite-dark/60 text-navy-base focus:border-ocean-base focus:outline-none">
                                @error('guest_phone') <p class="mt-1 text-xs text-coral-dark">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <label for="reserve-notes" class="font-label-eyebrow text-label-eyebrow uppercase text-navy-base">Personal Preferences &amp; Requests</label>
                                <span class="text-xs text-navy-light">Optional</span>
                            </div>
                            <textarea id="reserve-notes" rows="3" wire:model="notes" placeholder="Quiet high-floor preference, estimated arrival details..." class="w-full resize-none rounded-2xl bg-offwhite-light/90 p-4 border border-offwhite-dark/60 text-navy-base focus:border-ocean-base focus:outline-none"></textarea>
                            @error('notes') <p class="text-xs text-coral-dark">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="submitReservation" @disabled($isAvailableForDates === false) class="w-full rounded-full py-4 px-6 bg-coral-base hover:bg-coral-dark disabled:bg-offwhite-dark disabled:text-navy-light text-offwhite-light font-bold transition-colors coral-cta-shadow flex items-center justify-center gap-2">
                            <span wire:loading.remove wire:target="submitReservation">Confirm &amp; Submit Reservation</span>
                            <span wire:loading wire:target="submitReservation">Submitting reservation...</span>
                            <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                        </button>
                    </form>
                </section>

                <aside class="lg:col-span-5 lg:sticky lg:top-36">
                    <div class="rounded-3xl p-5 md:p-7 bg-offwhite-light/90 backdrop-blur-xl border border-offwhite-light glass-card-shadow">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-headline-lg text-xl text-navy-base font-bold">Transparent Price Summary</h2>
                            <span class="material-symbols-outlined text-ocean-base">receipt_long</span>
                        </div>
                        @if($selectedRoom)
                            <div class="mt-5 pb-5 border-b border-offwhite-dark">
                                <p class="font-semibold text-navy-base">{{ $selectedRoom->display_title }}</p>
                                <p class="text-sm text-navy-light">{{ $selectedRoom->building->name }} · Room #{{ $selectedRoom->number }}</p>
                                <p class="mt-2 text-sm text-navy-light">{{ $currency }}{{ number_format((float) $selectedRoom->room_price, 2) }} / night</p>
                            </div>
                        @endif

                        <div class="py-5 border-b border-offwhite-dark space-y-3">
                            @if($pricingSummary)
                                <div class="flex justify-between gap-3 text-sm text-navy-light">
                                    <span>{{ $currency }}{{ number_format((float) $selectedRoom->room_price, 2) }} × {{ $pricingSummary['nights'] }} {{ $pricingSummary['nights'] === 1 ? 'night' : 'nights' }}</span>
                                    <span>{{ $currency }}{{ number_format($pricingSummary['base_amount'], 2) }}</span>
                                </div>
                                @php($taxAmount = $pricingSummary['price'] - $pricingSummary['base_amount'])
                                @if($taxAmount > 0)
                                    <div class="flex justify-between gap-3 text-sm text-navy-light">
                                        <span>Tax ({{ (float) \App\Models\Setting::getValue('tax_rate', 0) }}%)</span>
                                        <span>{{ $currency }}{{ number_format($taxAmount, 2) }}</span>
                                    </div>
                                @endif
                            @else
                                <p class="text-sm text-navy-light">Choose check-in and check-out dates to calculate your stay total.</p>
                            @endif
                        </div>

                        <div class="py-5 flex items-end justify-between gap-3">
                            <div>
                                <span class="font-label-eyebrow text-[10px] uppercase tracking-wider text-navy-light">Estimated Total</span>
                                @if($pricingSummary)
                                    <p class="font-headline-lg text-3xl text-navy-base font-bold">{{ $currency }}{{ number_format($pricingSummary['price'], 2) }}</p>
                                @else
                                    <p class="font-headline-lg text-3xl text-navy-base font-bold">—</p>
                                @endif
                            </div>
                            @if($pricingSummary)
                                <span class="text-sm text-navy-light">{{ $pricingSummary['nights'] }} {{ $pricingSummary['nights'] === 1 ? 'night' : 'nights' }}</span>
                            @endif
                        </div>

                        @if($isAvailableForDates === false)
                            <div class="rounded-2xl bg-coral-base/10 border border-coral-base/20 p-4 text-sm text-coral-dark">
                                Selected room is unavailable for those dates.
                            </div>
                        @elseif($pricingSummary)
                            <div class="rounded-2xl bg-ocean-base/10 border border-ocean-base/15 p-4 text-sm text-navy-base">
                                <span class="material-symbols-outlined align-middle mr-1 text-ocean-base text-[18px]">verified_user</span>
                                Availability is rechecked when you submit your reservation.
                            </div>
                        @endif
                    </div>
                </aside>
            </div>
        @endif
    @endif
</div>
