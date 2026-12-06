<div class="flex flex-col w-full gap-6">
    @if($successMessage)
        <div role="status" class="rounded-2xl bg-ocean-base text-offwhite-light px-5 py-3 flex items-center justify-between shadow-sm">
            <span class="font-body-sm font-semibold">{{ $successMessage }}</span>
            <button type="button" wire:click="$set('successMessage', null)" class="text-sm font-bold" aria-label="Dismiss message">×</button>
        </div>
    @endif
    @error('status')
        <div role="alert" class="rounded-2xl bg-coral-base/10 border border-coral-base/20 text-coral-dark px-5 py-3 font-body-sm">{{ $message }}</div>
    @enderror

    <section class="rounded-3xl p-6 sm:p-8 bg-offwhite-light/85 backdrop-blur-xl shadow-xl border border-offwhite-light glass-card-shadow flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-14 h-14 rounded-full bg-ocean-base text-offwhite-light flex items-center justify-center font-headline-md font-bold shrink-0 shadow-sm">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($buyer->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <span class="font-label-eyebrow text-label-eyebrow text-ocean-base uppercase tracking-widest">My Account</span>
                <h1 class="font-headline-md text-2xl text-navy-base font-bold truncate">{{ $buyer->name }}</h1>
                <p class="font-body-sm text-navy-light flex items-center gap-2 flex-wrap">
                    <span>{{ $buyer->email }}</span>
                    @if($buyer->phone)<span aria-hidden="true">·</span><span class="font-data-mono text-xs">{{ $buyer->phone }}</span>@endif
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('rooms') }}" class="inline-flex items-center gap-2 h-11 px-5 rounded-full bg-offwhite-base hover:bg-offwhite-dark border border-offwhite-dark text-navy-base font-label-pill text-label-pill">
                <span class="material-symbols-outlined text-[18px] text-ocean-base">apartment</span>Explore Rooms
            </a>
            <a href="{{ route('reserve') }}" class="inline-flex items-center gap-2 h-11 px-6 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-label-pill font-bold coral-cta-shadow">
                <span class="material-symbols-outlined text-[18px]">add</span>Book a Room
            </a>
        </div>
    </section>

    <section class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2" aria-label="Filter bookings by status">
            <button type="button" wire:click="$set('statusFilter', '')" @class([
                'px-4 py-2 rounded-full font-label-pill text-xs',
                'bg-ocean-base text-offwhite-light shadow-sm' => $statusFilter === '',
                'bg-offwhite-light/85 text-navy-base border border-offwhite-dark' => $statusFilter !== '',
            ])>All Transactions</button>
            @foreach($statuses as $status)
                <button type="button" wire:click="$set('statusFilter', '{{ $status->id }}')" @class([
                    'px-4 py-2 rounded-full font-label-pill text-xs',
                    'bg-ocean-base text-offwhite-light shadow-sm' => $statusFilter === (string) $status->id,
                    'bg-offwhite-light/85 text-navy-base border border-offwhite-dark' => $statusFilter !== (string) $status->id,
                ])>{{ $status->status }}</button>
            @endforeach
        </div>
        <span class="font-data-mono text-xs text-navy-light">{{ $reservations->count() }} {{ $reservations->count() === 1 ? 'booking' : 'bookings' }} shown</span>
    </section>

    @if($reservations->isEmpty())
        <section class="rounded-3xl p-8 sm:p-12 bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark text-center flex flex-col items-center gap-2 glass-card-shadow">
            <span class="material-symbols-outlined text-4xl text-ocean-base">receipt_long</span>
            <h2 class="font-headline-sm text-xl text-navy-base font-bold">
                {{ $statusFilter === '' ? 'No bookings yet' : 'No bookings with this status' }}
            </h2>
            <p class="font-body-sm text-navy-light">Your reservations will appear here after you complete checkout.</p>
            <a href="{{ route('reserve') }}" class="inline-flex mt-3 px-5 py-3 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-label-pill font-bold">Book a Room</a>
        </section>
    @else
        <div class="grid grid-cols-1 gap-4">
            @foreach($reservations as $reservation)
                @php
                    $statusName = $reservation->status?->status ?? 'Unknown';
                    $isPending = $statusName === \App\Models\Status::PENDING;
                    $statusClass = match ($statusName) {
                        \App\Models\Status::PENDING => 'bg-coral-base/15 text-coral-dark border-coral-light/40',
                        \App\Models\Status::CANCELLED => 'bg-offwhite-dark text-navy-light border-offwhite-dark',
                        \App\Models\Status::CONFIRMED, \App\Models\Status::CHECKED_IN => 'bg-ocean-base text-offwhite-light border-ocean-base',
                        \App\Models\Status::COMPLETED => 'bg-navy-base text-offwhite-light border-navy-base',
                        default => 'bg-offwhite-base text-navy-base border-offwhite-dark',
                    };
                @endphp
                <article wire:key="reservation-{{ $reservation->id }}" class="rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark p-5 sm:p-6 glass-card-shadow flex flex-col gap-5">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                        <div class="flex items-start gap-4 min-w-0">
                            <div class="w-12 h-12 rounded-2xl bg-ocean-base text-offwhite-light flex items-center justify-center font-data-mono text-xs font-bold shrink-0 shadow-sm">
                                {{ $reservation->booking_code }}
                            </div>
                            <div class="flex flex-col gap-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h2 class="font-headline-sm text-navy-base font-bold">{{ $reservation->room?->display_title ?? 'Room unavailable' }}</h2>
                                    @if($reservation->room)
                                        <span class="px-2.5 py-0.5 rounded-full bg-offwhite-base text-navy-base font-data-mono text-[11px] font-bold">#{{ $reservation->room->number }}</span>
                                    @endif
                                </div>
                                <p class="font-body-sm text-navy-light">
                                    {{ $reservation->room?->building?->name ?? 'Building unavailable' }} ·
                                    {{ $reservation->check_in_date?->format('M d, Y') }} → {{ $reservation->check_out_date?->format('M d, Y') }}
                                    ({{ $reservation->nights }} {{ $reservation->nights === 1 ? 'night' : 'nights' }} · {{ $reservation->guests_count }} {{ $reservation->guests_count === 1 ? 'guest' : 'guests' }})
                                </p>
                                <p class="font-body-sm text-xs text-navy-light/80">
                                    Guest: {{ $reservation->guest_name }} ({{ $reservation->guest_email }})
                                    @if($reservation->guest_phone) · {{ $reservation->guest_phone }} @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 lg:justify-end shrink-0">
                            <div class="text-left lg:text-right">
                                <span class="font-label-eyebrow text-[10px] text-navy-light uppercase block">Total</span>
                                <span class="font-headline-sm font-bold text-coral-base tabular-nums">{{ $currency }}{{ number_format((float) $reservation->price, 2) }}</span>
                            </div>
                            <span class="inline-flex items-center gap-1.5 font-label-pill text-xs px-4 py-1.5 rounded-full font-bold border {{ $statusClass }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>{{ $statusName }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 border-t border-offwhite-dark pt-4">
                        <div>
                            <span class="font-label-eyebrow text-[10px] text-navy-light uppercase block">Check-in</span>
                            <span class="text-sm font-semibold text-navy-base">{{ $reservation->check_in_time ? \Illuminate\Support\Str::substr($reservation->check_in_time, 0, 5) : '—' }}</span>
                        </div>
                        <div>
                            <span class="font-label-eyebrow text-[10px] text-navy-light uppercase block">Guests</span>
                            <span class="text-sm font-semibold text-navy-base">{{ $reservation->guests_count }} / {{ $reservation->room?->people_number ?? '—' }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="font-label-eyebrow text-[10px] text-navy-light uppercase block">Notes</span>
                            <span class="text-sm text-navy-base">{{ $reservation->notes ?: 'No special requests' }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t border-offwhite-dark pt-4">
                        <a href="{{ route('booking.lookup', ['code' => $reservation->booking_code]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-offwhite-base border border-offwhite-dark text-navy-base font-label-pill text-xs hover:border-ocean-base">
                            <span class="material-symbols-outlined text-[16px]">receipt_long</span>View Receipt
                        </a>
                        @if($isPending)
                            <button
                                type="button"
                                wire:click="cancelReservation({{ $reservation->id }})"
                                wire:confirm="Cancel booking {{ $reservation->booking_code }}?"
                                wire:loading.attr="disabled"
                                wire:target="cancelReservation({{ $reservation->id }})"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-coral-dark text-coral-dark font-label-pill text-xs font-bold hover:bg-coral-dark hover:text-offwhite-light disabled:opacity-60 transition-all"
                            >
                                <span class="material-symbols-outlined text-[16px]">close</span>Cancel Booking
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
