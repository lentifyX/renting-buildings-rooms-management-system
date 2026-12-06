@component('layouts.admin')
    @php
        $currency = \Illuminate\Support\Facades\Schema::hasTable('settings') ? (\App\Models\Setting::getValue('currency_symbol', '$')) : '$';
        $todayLabel = \Illuminate\Support\Carbon::today()->format('M d, Y');
        $statusColors = [
            'Pending' => 'bg-coral-light',
            'Confirmed' => 'bg-ocean-light',
            'Checked In' => 'bg-ocean-base',
            'Completed' => 'bg-navy-base',
            'Cancelled' => 'bg-coral-dark',
        ];
        $badgeClasses = [
            'Pending' => 'bg-coral-light text-offwhite-light',
            'Confirmed' => 'bg-ocean-base text-on-primary',
            'Checked In' => 'bg-ocean-light text-offwhite-light',
            'Completed' => 'bg-navy-base text-offwhite-light',
            'Cancelled' => 'bg-coral-dark text-offwhite-light',
        ];
        $maxCount = max(1, collect($statusDistribution)->max('count') ?? 0);
    @endphp

    <div class="flex flex-col w-full gap-space-lg">
        <section class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md pb-space-xs">
            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-ocean-base"></span><span class="font-label-eyebrow text-label-eyebrow uppercase text-ocean-base tracking-widest">OPERATIONS OVERVIEW</span></div>
                <h1 class="font-headline-md text-headline-md text-navy-base tracking-tight font-bold">Executive PMS Control Center</h1>
                <p class="font-body-md text-body-md text-navy-light/80">Live performance, property occupancy, and real-time reservation dispatch.</p>
            </div>
            <div class="flex items-center flex-wrap gap-2.5">
                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-offwhite-light/90 backdrop-blur-xl border border-offwhite-dark shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-ocean-base">today</span><span class="font-body-sm font-bold text-navy-base">Today: {{ $todayLabel }}</span><span class="w-1.5 h-1.5 rounded-full bg-ocean-base"></span>
                </div>
                <a href="{{ url('/admin/reservations') }}" class="flex items-center gap-2 px-5 py-2 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-label-pill transition-all coral-cta-shadow">
                    <span class="material-symbols-outlined text-[18px]">calendar_month</span><span>Manage Reservations</span>
                </a>
            </div>
        </section>

        <!-- 3 KPI Cards -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-space-lg">
            <div class="relative overflow-hidden rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark p-6 glass-card-shadow flex flex-col justify-between h-full">
                <div class="flex items-center justify-between pb-4"><span class="font-label-pill text-navy-light uppercase tracking-wider">Active Buildings &amp; Rooms</span><div class="w-8 h-8 rounded-full bg-surface-container-low flex items-center justify-center text-ocean-base"><span class="material-symbols-outlined text-[20px]">apartment</span></div></div>
                <div class="flex flex-col gap-3">
                    <div class="font-headline-lg text-headline-lg text-navy-base font-bold tabular-nums">{{ $kpis['available_rooms'] }} / {{ $kpis['total_rooms'] }} Ready</div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-ocean-base text-on-primary font-label-pill text-body-sm font-semibold w-fit"><span class="w-1.5 h-1.5 rounded-full bg-tertiary-fixed"></span>{{ $kpis['active_buildings'] }} Active Properties</span>
                </div>
            </div>

            <div class="relative overflow-hidden rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark p-6 glass-card-shadow flex flex-col justify-between h-full">
                <div class="flex items-center justify-between pb-4"><span class="font-label-pill text-navy-light uppercase tracking-wider">Active Reservations</span><div class="w-8 h-8 rounded-full bg-surface-container-low flex items-center justify-center text-ocean-light"><span class="material-symbols-outlined text-[20px]">hotel</span></div></div>
                <div class="flex flex-col gap-3">
                    <div class="font-headline-lg text-headline-lg text-navy-base font-bold tabular-nums">{{ $kpis['active_reservations'] }} Recorded</div>
                    <div class="flex items-center flex-wrap gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-ocean-light text-on-primary font-label-pill text-body-sm font-semibold"><span class="w-1.5 h-1.5 rounded-full bg-offwhite-light"></span>Today's Occupancy: {{ $kpis['occupancy_percent'] }}%</span>
                        <span class="font-body-sm text-navy-light/80">{{ $kpis['pending_reservations'] }} pending</span>
                    </div>
                </div>
            </div>

            <div class="relative overflow-hidden rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark p-6 glass-card-shadow flex flex-col justify-between h-full">
                <div class="flex items-center justify-between pb-4"><span class="font-label-pill text-navy-light uppercase tracking-wider">Gross Booking Revenue</span><div class="w-8 h-8 rounded-full bg-secondary-fixed/50 flex items-center justify-center text-coral-base"><span class="material-symbols-outlined text-[20px]">payments</span></div></div>
                <div class="flex flex-col gap-3">
                    <div class="font-headline-lg text-headline-lg text-coral-base font-bold tabular-nums">{{ $currency }}{{ number_format((float) $kpis['gross_revenue'], 2) }}</div>
                    <div class="flex items-center flex-wrap gap-2"><span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-fixed text-coral-dark font-label-pill text-body-sm font-semibold"><span class="material-symbols-outlined text-[14px]">verified</span>Confirmed &amp; Active</span><span class="font-body-sm text-navy-light/80">Excludes cancelled</span></div>
                </div>
            </div>
        </section>

        <!-- Solid Bar Chart (Zero Gradients) -->
        <section class="rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark p-6 glass-card-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between pb-1 flex-wrap gap-2">
                <div><h2 class="font-headline-sm text-navy-base font-bold">Reservations by Status &amp; Room Demand</h2><p class="font-body-sm text-navy-light/80">Live distribution across booking lifecycle</p></div>
                <div class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-low text-navy-light font-body-sm text-[12px] font-semibold"><span>Live Database Sync</span></div>
            </div>
            <div class="mt-8 pt-4 pb-2 border-b border-offwhite-dark">
                <div class="h-56 flex items-end justify-between gap-4 px-4 sm:px-8">
                    @foreach($statusDistribution as $item)
                        @php
                            $count = (int) $item['count'];
                            $height = $count <= 0 ? 12 : max(14, (int) round(($count / $maxCount) * 100));
                            $barColor = $statusColors[$item['status']] ?? 'bg-ocean-base';
                        @endphp
                        <div class="flex-1 flex flex-col items-center h-full justify-end">
                            <span class="font-body-sm text-[12px] font-bold text-navy-base mb-2 tabular-nums">{{ $count }}</span>
                            <div class="w-full max-w-[56px] {{ $barColor }} rounded-t-lg" style="height: {{ $height }}%;"></div>
                            <span class="font-label-pill text-[11px] text-navy-light mt-2.5 font-semibold text-center">{{ $item['status'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="pt-5 flex flex-wrap items-center gap-y-2 gap-x-5">
                @foreach($statusDistribution as $item)
                    @php $barColor = $statusColors[$item['status']] ?? 'bg-ocean-base'; @endphp
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-[3px] {{ $barColor }}"></span><span class="font-body-sm text-navy-base font-semibold">{{ $item['status'] }} ({{ $item['count'] }})</span></div>
                @endforeach
            </div>
        </section>

        <!-- Upcoming Arrivals -->
        <section class="rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark p-6 glass-card-shadow flex flex-col gap-space-md">
            <div class="flex items-center justify-between pb-2 border-b border-offwhite-dark">
                <div><h2 class="font-headline-sm text-navy-base font-bold">Upcoming Arrivals &amp; Active Stays</h2><p class="font-body-sm text-navy-light/80">Latest reservation bookings synchronized from Guest Portal &amp; Front Desk</p></div>
                <a href="{{ url('/admin/reservations') }}" class="font-label-pill text-xs text-ocean-base hover:text-ocean-dark">View All &rarr;</a>
            </div>
            <div class="flex flex-col gap-2.5">
                @forelse($upcomingReservations as $reservation)
                    @php
                        $statusName = $reservation['status']['status'] ?? 'Pending';
                        $badgeClass = $badgeClasses[$statusName] ?? 'bg-ocean-base text-offwhite-light';
                        $checkIn = $reservation['check_in_date'] ? \Illuminate\Support\Carbon::parse($reservation['check_in_date'])->format('M d, Y') : '—';
                        $checkOut = $reservation['check_out_date'] ? \Illuminate\Support\Carbon::parse($reservation['check_out_date'])->format('M d, Y') : '—';
                    @endphp
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-4 rounded-xl bg-surface-container-low border border-offwhite-dark">
                        <div class="flex items-center gap-3 min-w-[200px]">
                            <div class="w-10 h-10 rounded-full bg-ocean-base/10 flex items-center justify-center text-ocean-base shrink-0"><span class="material-symbols-outlined text-[20px]">door_front</span></div>
                            <div class="flex flex-col">
                                <span class="font-headline-sm text-body-sm font-bold text-navy-base">Room #{{ $reservation['room']['number'] ?? '—' }}</span>
                                <span class="font-label-eyebrow text-[11px] text-navy-light uppercase">{{ $reservation['building']['name'] ?? 'Blue Rent' }}</span>
                            </div>
                        </div>
                        <div class="flex flex-col min-w-[180px]">
                            <span class="font-body-md text-navy-base font-bold">{{ $reservation['guest_name'] }}</span>
                            <span class="font-body-sm text-navy-light/75 font-data-mono text-xs">{{ $reservation['booking_code'] }} • {{ $reservation['guests_count'] }} {{ $reservation['guests_count'] === 1 ? 'Guest' : 'Guests' }}</span>
                        </div>
                        <div class="flex flex-col min-w-[160px] text-body-sm tabular-nums">
                            <div class="flex items-center gap-1.5 text-navy-light"><span class="text-xs font-semibold uppercase">Check-in:</span><span class="font-bold text-navy-base">{{ $checkIn }}</span></div>
                            <div class="flex items-center gap-1.5 text-navy-light"><span class="text-xs font-semibold uppercase">Check-out:</span><span class="font-bold text-navy-base">{{ $checkOut }}</span></div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-pill text-[11px] font-bold uppercase {{ $badgeClass }}"><span class="w-1.5 h-1.5 rounded-full bg-offwhite-light"></span>{{ $statusName }}</span>
                        <a href="{{ url('/admin/reservations') }}" class="font-label-pill text-xs font-bold text-ocean-base hover:underline">Manage &rarr;</a>
                    </div>
                @empty
                    <div class="p-6 rounded-xl bg-surface-container-low border border-offwhite-dark text-center">
                        <p class="font-body-md text-navy-base font-semibold">No upcoming arrivals or active stays.</p>
                        <p class="font-body-sm text-navy-light/80 mt-1">New reservations will appear here in real time.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endcomponent
