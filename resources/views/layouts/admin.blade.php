<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Blue Rent PMS' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-offwhite-base font-body-md text-on-surface antialiased overflow-x-hidden">
    @php
        $authUser = auth()->user();
        $initials = $authUser ? collect(preg_split('/\s+/', trim($authUser->name)))->filter()->take(2)->map(fn($p) => mb_strtoupper(mb_substr($p,0,1)))->implode('') : 'BR';
        $isAdmin = $authUser && method_exists($authUser, 'hasRole') ? $authUser->hasRole('admin') : false;
        $navBase = 'flex items-center gap-2.5 px-3 py-2 rounded-full font-label-pill transition-all';
        $navActive = $navBase . ' bg-ocean-base text-on-primary font-bold shadow-sm';
        $navIdle = $navBase . ' text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface';
        $pendingCount = \Illuminate\Support\Facades\Schema::hasTable('reservations') && \Illuminate\Support\Facades\Schema::hasTable('statuses')
            ? \App\Models\Reservation::whereHas('status', fn($q) => $q->where('status', 'Pending'))->count()
            : 0;
    @endphp

    <aside id="admin-sidebar" class="fixed left-0 top-0 h-screen w-[260px] bg-offwhite-light/90 backdrop-blur-xl border-r border-offwhite-dark z-50 flex flex-col justify-between p-space-md shadow-[0_1px_8px_rgba(0,0,0,0.04)] -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="flex flex-col gap-space-md w-full">
            <div class="flex items-center justify-between px-space-xs pb-space-sm border-b border-offwhite-dark">
                <a href="{{ url('/admin') }}" class="flex items-center gap-space-sm">
                    <div class="w-9 h-9 rounded-full bg-ocean-base flex items-center justify-center text-on-primary shadow-sm"><span class="material-symbols-outlined text-[20px]">domain</span></div>
                    <div>
                        <div class="font-headline-sm text-body-sm text-navy-base font-bold tracking-tight">Blue Rent PMS</div>
                        <div class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-ocean-base"></span><span class="font-label-eyebrow text-[10px] text-navy-light uppercase">Online</span></div>
                    </div>
                </a>
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.add('-translate-x-full')" class="lg:hidden w-8 h-8 rounded-full bg-offwhite-base flex items-center justify-center text-navy-base" aria-label="Close menu">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <nav class="flex flex-col gap-space-xs overflow-y-auto max-h-[calc(100vh-210px)] pr-1">
                <a href="{{ url('/admin') }}" class="{{ request()->is('admin') ? $navActive : $navIdle }}">
                    <span class="material-symbols-outlined text-[18px]">space_dashboard</span><span>Dashboard</span>
                </a>

                <div class="pt-2 pb-1 px-3 font-label-eyebrow text-navy-light tracking-wider uppercase opacity-75">Operations</div>
                <a href="{{ url('/admin/reservations') }}" class="{{ request()->is('admin/reservations*') ? $navActive : $navIdle }} justify-between">
                    <span class="flex items-center gap-2.5"><span class="material-symbols-outlined text-[18px]">calendar_month</span><span>Reservations</span></span>
                    @if($pendingCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ request()->is('admin/reservations*') ? 'bg-offwhite-light text-ocean-base' : 'bg-coral-base text-offwhite-light' }}">{{ $pendingCount }}</span>
                    @endif
                </a>

                <div class="pt-2 pb-1 px-3 font-label-eyebrow text-navy-light tracking-wider uppercase opacity-75">Property Catalog</div>
                <a href="{{ url('/admin/buildings') }}" class="{{ request()->is('admin/buildings*') ? $navActive : $navIdle }}">
                    <span class="material-symbols-outlined text-[18px]">apartment</span><span>Buildings</span>
                </a>
                <a href="{{ url('/admin/rooms') }}" class="{{ request()->is('admin/rooms*') ? $navActive : $navIdle }}">
                    <span class="material-symbols-outlined text-[18px]">bed</span><span>Rooms</span>
                </a>

                <div class="pt-2 pb-1 px-3 font-label-eyebrow text-navy-light tracking-wider uppercase opacity-75">Access &amp; Settings</div>
                <a href="{{ url('/admin/users') }}" class="{{ request()->is('admin/users*') ? $navActive : $navIdle }}">
                    <span class="material-symbols-outlined text-[18px]">group</span><span>Users &amp; Roles</span>
                </a>
                <a href="{{ url('/admin/settings') }}" class="{{ request()->is('admin/settings*') ? $navActive : $navIdle }}">
                    <span class="material-symbols-outlined text-[18px]">settings</span><span>Settings</span>
                </a>
            </nav>
        </div>

        <div class="pt-space-sm border-t border-offwhite-dark">
            <div class="flex items-center justify-between p-2 rounded-full bg-offwhite-base border border-offwhite-dark">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-ocean-base flex items-center justify-center text-on-primary font-headline-sm text-body-sm font-bold shrink-0">{{ $initials }}</div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-label-pill text-body-sm text-navy-base font-bold leading-tight truncate">{{ $authUser->name ?? 'Admin' }}</span>
                        <span class="font-label-eyebrow text-[10px] text-navy-light uppercase">{{ $isAdmin ? 'Admin' : 'User' }}</span>
                    </div>
                </div>
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" title="Sign Out" class="w-8 h-8 rounded-full hover:bg-coral-base hover:text-offwhite-light text-navy-light flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[18px]">logout</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-[260px]">
        <header class="fixed top-0 left-0 lg:left-[260px] right-0 h-16 bg-offwhite-light/85 backdrop-blur-xl border-b border-offwhite-dark z-40 flex items-center justify-between px-space-md lg:px-space-lg shadow-[0_1px_8px_rgba(0,0,0,0.03)]">
            <div class="flex items-center gap-space-md">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.toggle('-translate-x-full')" class="lg:hidden w-9 h-9 rounded-full bg-offwhite-base border border-offwhite-dark flex items-center justify-center text-navy-base" aria-label="Open menu">
                    <span class="material-symbols-outlined text-[20px]">menu</span>
                </button>
                <a href="{{ url('/admin/reservations') }}" class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-offwhite-base border border-offwhite-dark text-navy-light font-body-sm hover:border-ocean-base transition-colors">
                    <span class="material-symbols-outlined text-[16px]">search</span><span class="text-xs text-navy-light/70">Search reservations, rooms, guests...</span>
                </a>
            </div>
            <div class="flex items-center gap-space-sm sm:gap-space-md">
                <a href="{{ url('/admin/reservations') }}" class="relative flex items-center" title="Pending Reservations">
                    <span class="w-9 h-9 rounded-full bg-offwhite-base border border-offwhite-dark flex items-center justify-center text-navy-base"><span class="material-symbols-outlined text-[18px]">notifications</span></span>
                    @if($pendingCount > 0)
                        <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-coral-base text-on-error font-data-mono text-[9px] font-bold flex items-center justify-center">{{ $pendingCount }}</span>
                    @endif
                </a>
                <a class="hidden sm:flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-offwhite-dark bg-offwhite-light text-navy-base font-label-pill text-body-sm hover:border-ocean-base hover:text-ocean-base transition-colors" href="{{ url('/') }}">
                    <span>View Guest Portal</span><span class="material-symbols-outlined text-[14px]">north_east</span>
                </a>
                <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-on-primary font-label-pill text-xs font-bold">{{ $initials }}</div>
            </div>
        </header>

        <main class="pt-24 px-space-md lg:px-space-xl pb-16">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
