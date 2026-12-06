<x-layouts.admin>
    @php
        $statusBadge = [
            'Pending' => 'bg-coral-light text-offwhite-light',
            'Confirmed' => 'bg-ocean-base text-offwhite-light',
            'Checked In' => 'bg-ocean-light text-offwhite-light',
            'Completed' => 'bg-navy-base text-offwhite-light',
            'Cancelled' => 'bg-coral-dark text-offwhite-light',
        ];
    @endphp

    <div class="flex flex-col gap-space-lg pb-12">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md">
            <div class="flex flex-col gap-1.5">
                <div class="flex items-center gap-2"><span class="font-label-eyebrow text-navy-light uppercase">OPERATIONS</span><span class="text-xs text-navy-light/40">/</span><span class="font-label-eyebrow text-ocean-base uppercase font-bold">RESERVATIONS</span></div>
                <h1 class="font-headline-lg text-navy-base font-bold tracking-tight">Reservations Management</h1>
                <p class="font-body-md text-navy-light max-w-2xl">Overview of guest bookings, room allocations, lifecycle statuses, and real-time overlap validation.</p>
            </div>
            <button type="button" wire:click="openCreateModal" class="flex items-center gap-2 px-5 py-2.5 rounded-full bg-coral-base text-offwhite-light font-label-pill font-bold coral-cta-shadow hover:bg-coral-dark">
                <span class="material-symbols-outlined text-[18px]">add</span><span>New Reservation</span>
            </button>
        </div>

        @if($toastMessage)
            <div class="rounded-full bg-navy-dark text-on-primary px-5 py-3 flex items-center justify-between shadow-lg">
                <span class="font-body-sm">{{ $toastMessage }}</span>
                <button type="button" wire:click="$set('toastMessage', '')" class="text-xs font-bold px-2">✕</button>
            </div>
        @endif

        @if($errors->has('check_in_date'))
            <div class="rounded-2xl border border-coral-base/30 bg-secondary-fixed/40 px-4 py-3 text-coral-dark font-body-sm">{{ $errors->first('check_in_date') }}</div>
        @endif

        <div class="w-full p-2.5 rounded-3xl lg:rounded-full bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-light glass-card-shadow flex flex-col lg:flex-row items-center justify-between gap-space-sm">
            <div class="flex items-center gap-2 px-4 py-2 w-full lg:w-96 rounded-full bg-offwhite-base border border-offwhite-dark/60">
                <span class="material-symbols-outlined text-navy-light text-[18px]">search</span>
                <input wire:model.live.debounce.300ms="search" class="w-full bg-transparent text-navy-base font-body-sm focus:outline-none" placeholder="Search guest name, room, or 5-char code..." type="text">
            </div>
            <div class="flex items-center gap-2 overflow-x-auto w-full lg:w-auto px-1 py-1">
                <button type="button" wire:click="setStatusFilter('')" class="px-3.5 py-1.5 rounded-full font-label-pill text-body-sm {{ $statusFilter === '' ? 'bg-ocean-base text-offwhite-light font-bold shadow-sm' : 'bg-offwhite-base text-navy-base border border-offwhite-dark' }}">All Statuses</button>
                @foreach($statuses as $status)
                    @if(in_array($status->status, ['Pending','Confirmed','Checked In','Completed'], true))
                        <button type="button" wire:click="setStatusFilter('{{ $status->id }}')" class="px-3.5 py-1.5 rounded-full font-label-pill text-body-sm {{ (string)$statusFilter === (string)$status->id ? 'bg-ocean-base text-offwhite-light font-bold shadow-sm' : 'bg-offwhite-base text-navy-base border border-offwhite-dark' }}">
                            {{ $status->status }} ({{ (int) ($statusCounts[$status->id] ?? 0) }})
                        </button>
                    @endif
                @endforeach
            </div>
        </div>

        <div class="w-full rounded-3xl bg-offwhite-light/80 backdrop-blur-xl border border-offwhite-light glass-card-shadow p-space-md lg:p-space-lg flex flex-col">
            <div class="flex items-center justify-between pb-space-md border-b border-offwhite-dark/80 mb-space-sm">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-ocean-base flex items-center justify-center text-offwhite-light"><span class="material-symbols-outlined text-[18px]">calendar_month</span></div>
                    <div><h2 class="font-headline-sm text-navy-base font-bold">Bookings Directory</h2><span class="font-body-sm text-navy-light">Click Details on any row to expand allocation &amp; status editor</span></div>
                </div>
                <span class="px-3 py-1 rounded-full bg-ocean-base/10 text-ocean-base font-label-pill text-xs font-bold">{{ $reservations->count() }} Reservations</span>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-offwhite-dark/60 text-navy-light font-label-eyebrow text-label-eyebrow uppercase">
                            <th class="py-3 px-3 font-bold">Booking Code</th>
                            <th class="py-3 px-3 font-bold">Guest</th>
                            <th class="py-3 px-3 font-bold">Room &amp; Building</th>
                            <th class="py-3 px-3 font-bold">Check-in</th>
                            <th class="py-3 px-3 font-bold">Check-out</th>
                            <th class="py-3 px-3 font-bold">Total</th>
                            <th class="py-3 px-3 font-bold">Status</th>
                            <th class="py-3 px-3 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-offwhite-dark/40 font-body-sm">
                        @forelse($reservations as $reservation)
                            @php
                                $statusName = $reservation->status?->status ?? 'Pending';
                                $badge = $statusBadge[$statusName] ?? 'bg-ocean-base text-offwhite-light';
                                $isExpanded = $expandedId === $reservation->id;
                            @endphp
                            <tr class="hover:bg-offwhite-base/70 {{ $isExpanded ? 'bg-offwhite-base/60' : '' }}">
                                <td class="py-3.5 px-3"><span class="px-2.5 py-1 rounded-full font-data-mono text-xs font-bold bg-ocean-base/10 text-ocean-base">{{ $reservation->booking_code }}</span></td>
                                <td class="py-3.5 px-3"><div class="font-bold text-navy-base">{{ $reservation->guest_name }}</div><div class="text-xs text-navy-light">{{ $reservation->guest_email }}</div></td>
                                <td class="py-3.5 px-3"><div class="font-bold text-navy-base">Room #{{ $reservation->room?->number }}</div><div class="text-xs text-navy-light">{{ $reservation->room?->building?->name ?? '—' }}</div></td>
                                <td class="py-3.5 px-3 tabular-nums">{{ optional($reservation->check_in_date)->format('M d, Y') }}</td>
                                <td class="py-3.5 px-3 tabular-nums">{{ optional($reservation->check_out_date)->format('M d, Y') }}</td>
                                <td class="py-3.5 px-3 font-bold tabular-nums">{{ $currency }}{{ number_format((float) $reservation->price, 2) }}<div class="text-[10px] text-navy-light font-normal">{{ $reservation->nights }} {{ $reservation->nights == 1 ? 'night' : 'nights' }}</div></td>
                                <td class="py-3.5 px-3"><span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-label-pill text-[11px] font-bold {{ $badge }}">{{ $statusName }}</span></td>
                                <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                    @if($statusName === 'Pending')
                                        <button type="button" wire:click="quickUpdateStatus({{ $reservation->id }}, 'Confirmed')" class="px-2.5 py-1 rounded-full bg-ocean-base text-offwhite-light font-label-pill text-[11px]">Confirm</button>
                                    @elseif($statusName === 'Confirmed')
                                        <button type="button" wire:click="quickUpdateStatus({{ $reservation->id }}, 'Checked In')" class="px-2.5 py-1 rounded-full bg-ocean-base text-offwhite-light font-label-pill text-[11px]">Check In</button>
                                    @endif
                                    <button type="button" wire:click="toggleExpand({{ $reservation->id }})" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-offwhite-dark bg-offwhite-light text-navy-base font-label-pill text-xs font-bold ml-1">{{ $isExpanded ? 'Close' : 'Details' }} <span class="text-[10px]">{{ $isExpanded ? '▴' : '▾' }}</span></button>
                                </td>
                            </tr>
                            @if($isExpanded && isset($edit[$reservation->id]))
                                @php $row = $edit[$reservation->id]; @endphp
                                <tr class="bg-offwhite-base/60">
                                    <td colspan="8" class="p-4 lg:p-5">
                                        <div class="rounded-2xl bg-offwhite-light border border-offwhite-dark p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                                            <div class="lg:col-span-8 flex flex-col gap-4">
                                                <div class="flex items-center justify-between gap-3">
                                                    <h3 class="font-headline-sm text-navy-base font-bold">Details / Allocation</h3>
                                                    <span class="font-data-mono text-xs text-navy-light">Booking {{ $reservation->booking_code }}</span>
                                                </div>
                                                @if($errors->has("edit.$reservation->id.check_in_date"))
                                                    <div class="rounded-xl border border-coral-base/30 bg-secondary-fixed/40 px-3 py-2 text-coral-dark text-sm">{{ $errors->first("edit.$reservation->id.check_in_date") }}</div>
                                                @endif
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Status</span>
                                                        <select wire:model="edit.{{ $reservation->id }}.status_id" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                            @foreach($statuses as $status)
                                                                <option value="{{ $status->id }}">{{ $status->status }}</option>
                                                            @endforeach
                                                        </select>
                                                        @error("edit.$reservation->id.status_id") <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
                                                    </label>
                                                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Allocated Room</span>
                                                        <select wire:model.live="edit.{{ $reservation->id }}.room_id" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                            @foreach($rooms as $room)
                                                                <option value="{{ $room->id }}">Room #{{ $room->number }} — {{ $room->building?->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        @error("edit.$reservation->id.room_id") <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
                                                    </label>
                                                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Guest Name</span>
                                                        <input wire:model="edit.{{ $reservation->id }}.guest_name" type="text" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                        @error("edit.$reservation->id.guest_name") <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
                                                    </label>
                                                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Guest Email</span>
                                                        <input wire:model="edit.{{ $reservation->id }}.guest_email" type="email" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                        @error("edit.$reservation->id.guest_email") <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
                                                    </label>
                                                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Guest Phone</span>
                                                        <input wire:model="edit.{{ $reservation->id }}.guest_phone" type="text" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                    </label>
                                                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Guests</span>
                                                        <input wire:model="edit.{{ $reservation->id }}.guests_count" type="number" min="1" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                        @error("edit.$reservation->id.guests_count") <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
                                                    </label>
                                                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Check-in Date</span>
                                                        <input wire:model.live="edit.{{ $reservation->id }}.check_in_date" type="date" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                    </label>
                                                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Check-out Date</span>
                                                        <input wire:model.live="edit.{{ $reservation->id }}.check_out_date" type="date" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                        @error("edit.$reservation->id.check_out_date") <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
                                                    </label>
                                                    <label class="flex flex-col gap-1.5 md:col-span-2"><span class="font-label-pill text-navy-light text-xs font-bold">Check-in Time</span>
                                                        <input wire:model="edit.{{ $reservation->id }}.check_in_time" type="time" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                                                    </label>
                                                </div>
                                                <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Notes</span>
                                                    <textarea wire:model="edit.{{ $reservation->id }}.notes" rows="3" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm"></textarea>
                                                </label>
                                            </div>
                                            <div class="lg:col-span-4 flex flex-col gap-4">
                                                <div class="rounded-xl bg-offwhite-base border border-offwhite-dark p-4 flex flex-col gap-3">
                                                    <h4 class="font-label-eyebrow text-navy-light uppercase">Billing Summary</h4>
                                                    <div class="flex justify-between font-body-sm text-navy-light"><span>Duration</span><span class="font-bold text-navy-base tabular-nums">{{ (int) $row['nights'] }} {{ (int) $row['nights'] === 1 ? 'night' : 'nights' }}</span></div>
                                                    <div class="flex justify-between font-body-sm text-navy-light"><span>Rate Logic</span><span class="font-bold text-navy-base">Flat / Night</span></div>
                                                    <div class="flex justify-between font-body-sm text-navy-light"><span>Base Amount</span><span class="font-bold text-navy-base tabular-nums">{{ $currency }}{{ number_format((float) $row['base_amount'], 2) }}</span></div>
                                                    <div class="pt-2 border-t border-offwhite-dark flex justify-between items-end"><span class="font-body-sm font-bold text-navy-base">Total</span><span class="font-headline-sm text-navy-base font-bold tabular-nums">{{ $currency }}{{ number_format((float) $row['price'], 2) }}</span></div>
                                                </div>
                                                <div class="flex flex-col gap-2 mt-auto">
                                                    <button type="button" wire:click="updateReservation({{ $reservation->id }})" class="w-full px-4 py-2.5 rounded-full bg-ocean-base text-offwhite-light font-label-pill font-bold">Save Changes</button>
                                                    <button type="button" wire:click="deleteReservation({{ $reservation->id }})" wire:confirm="Delete reservation {{ $reservation->booking_code }}?" class="w-full px-4 py-2.5 rounded-full border border-coral-base/40 text-coral-dark font-label-pill font-bold">Delete Reservation</button>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 text-center">
                                    <p class="font-body-md text-navy-base font-semibold">No reservations found.</p>
                                    <p class="font-body-sm text-navy-light/80 mt-1">Try a different filter or create a new reservation.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($showModal)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-navy-dark/35 backdrop-blur-sm">
            <div class="w-full max-w-3xl rounded-3xl bg-offwhite-light border border-offwhite-dark shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-offwhite-dark bg-offwhite-base/70">
                    <div>
                        <h2 class="font-headline-sm text-navy-base font-bold">New Reservation</h2>
                        <p class="font-body-sm text-navy-light">Manual booking entry. Overlap and capacity are validated before save.</p>
                    </div>
                    <button type="button" wire:click="closeModal" class="w-9 h-9 rounded-full bg-offwhite-light border border-offwhite-dark flex items-center justify-center text-navy-base">✕</button>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Guest Name *</span><input wire:model="guest_name" type="text" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">@error('guest_name') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror</label>
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Guest Email *</span><input wire:model="guest_email" type="email" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">@error('guest_email') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror</label>
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Guest Phone</span><input wire:model="guest_phone" type="text" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">@error('guest_phone') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror</label>
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Room *</span>
                        <select wire:model.live="room_id" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                            <option value="">Select room</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}">Room #{{ $room->number }} — {{ $room->building?->name }} ({{ $currency }}{{ number_format((float)$room->price,2) }}/night)</option>
                            @endforeach
                        </select>
                        @error('room_id') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
                    </label>
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Check-in Date *</span><input wire:model.live="check_in_date" type="date" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">@error('check_in_date') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror</label>
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Check-out Date *</span><input wire:model.live="check_out_date" type="date" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">@error('check_out_date') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror</label>
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Guests Count *</span><input wire:model="guests_count" type="number" min="1" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">@error('guests_count') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror</label>
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Check-in Time</span><input wire:model="check_in_time" type="time" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">@error('check_in_time') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror</label>
                    <label class="flex flex-col gap-1.5"><span class="font-label-pill text-navy-light text-xs font-bold">Status *</span>
                        <select wire:model="status_id" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm">
                            @foreach($statuses as $status)
                                <option value="{{ $status->id }}">{{ $status->status }}</option>
                            @endforeach
                        </select>
                        @error('status_id') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
                    </label>
                    <div class="flex flex-col gap-1.5 justify-end">
                        <div class="rounded-xl bg-offwhite-base border border-offwhite-dark px-4 py-3">
                            <div class="flex justify-between font-body-sm text-navy-light"><span>Estimated total</span><span class="font-bold text-navy-base tabular-nums">{{ $currency }}{{ number_format((float) $createTotal, 2) }}</span></div>
                            <div class="flex justify-between font-body-sm text-navy-light mt-1"><span>Nights</span><span class="font-bold text-navy-base tabular-nums">{{ $createNights }}</span></div>
                        </div>
                    </div>
                    <label class="flex flex-col gap-1.5 md:col-span-2"><span class="font-label-pill text-navy-light text-xs font-bold">Notes</span><textarea wire:model="notes" rows="3" class="px-3 py-2.5 rounded-xl border border-offwhite-dark bg-offwhite-base font-body-sm"></textarea>@error('notes') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror</label>
                </div>
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-offwhite-dark bg-offwhite-base/50">
                    <button type="button" wire:click="closeModal" class="px-4 py-2.5 rounded-full border border-offwhite-dark text-navy-base font-label-pill font-bold">Cancel</button>
                    <button type="button" wire:click="createReservation" class="px-5 py-2.5 rounded-full bg-coral-base text-offwhite-light font-label-pill font-bold coral-cta-shadow hover:bg-coral-dark">Create Reservation</button>
                </div>
            </div>
        </div>
    @endif
</x-layouts.admin>
