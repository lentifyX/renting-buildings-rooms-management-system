<!DOCTYPE html>
<html lang="en">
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
            </div>
            <nav class="flex flex-col gap-space-xs">
                <a href="{{ url('/admin') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-full font-label-pill text-on-surface-variant hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">space_dashboard</span><span>Dashboard</span></a>
                <div class="pt-2 pb-1 px-3 font-label-eyebrow text-navy-light uppercase opacity-75">Operations</div>
                <a href="{{ url('/admin/reservations') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-full font-label-pill text-on-surface-variant hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">calendar_month</span><span>Reservations</span></a>
                <div class="pt-2 pb-1 px-3 font-label-eyebrow text-navy-light uppercase opacity-75">Property Catalog</div>
                <a href="{{ url('/admin/buildings') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-full font-label-pill {{ request()->routeIs('admin.buildings') ? 'bg-ocean-base text-on-primary font-bold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high' }}"><span class="material-symbols-outlined text-[18px]">apartment</span><span>Buildings</span></a>
                <a href="{{ url('/admin/rooms') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-full font-label-pill {{ request()->routeIs('admin.rooms') ? 'bg-ocean-base text-on-primary font-bold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high' }}"><span class="material-symbols-outlined text-[18px]">bed</span><span>Rooms</span></a>
                <div class="pt-2 pb-1 px-3 font-label-eyebrow text-navy-light uppercase opacity-75">Access &amp; Settings</div>
                <a href="{{ url('/admin/users') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-full font-label-pill text-on-surface-variant hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">group</span><span>Users &amp; Roles</span></a>
                <a href="{{ url('/admin/settings') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-full font-label-pill text-on-surface-variant hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">settings</span><span>Settings</span></a>
            </nav>
        </div>
        <div class="pt-space-sm border-t border-offwhite-dark">
            <div class="flex items-center justify-between p-2 rounded-full bg-offwhite-base border border-offwhite-dark">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-ocean-base flex items-center justify-center text-on-primary font-bold text-body-sm">{{ auth()->user() ? strtoupper(substr(auth()->user()->name,0,2)) : 'AB' }}</div>
                    <div><span class="font-label-pill text-body-sm text-navy-base font-bold block">{{ auth()->user()->name ?? 'Admin' }}</span><span class="font-label-eyebrow text-[10px] text-navy-light uppercase">Admin</span></div>
                </div>
                <a href="{{ url('/') }}" class="w-8 h-8 rounded-full hover:bg-coral-base hover:text-offwhite-light text-navy-light flex items-center justify-center" title="Back to site"><span class="material-symbols-outlined text-[18px]">logout</span></a>
            </div>
        </div>
    </aside>

    <div class="lg:pl-[260px]">
        <header class="fixed top-0 left-0 lg:left-[260px] right-0 h-16 bg-offwhite-light/85 backdrop-blur-xl border-b border-offwhite-dark z-40 flex items-center justify-between px-space-md lg:px-space-lg">
            <button type="button" onclick="document.getElementById('admin-sidebar').classList.toggle('-translate-x-full')" class="lg:hidden w-9 h-9 rounded-full bg-offwhite-base border border-offwhite-dark flex items-center justify-center text-navy-base"><span class="material-symbols-outlined text-[20px]">menu</span></button>
            <div></div>
            <div class="flex items-center gap-space-md"><a class="px-3.5 py-1.5 rounded-full border border-offwhite-dark bg-offwhite-light text-navy-base font-label-pill text-body-sm hover:border-ocean-base" href="{{ url('/') }}">View Guest Portal ↗</a></div>
        </header>

        <main class="pt-24 px-space-md lg:px-space-xl pb-16">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
