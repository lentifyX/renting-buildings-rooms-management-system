<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? (config('app.name', 'Blue Rent') . ' — Curated Spaces. Effortless Stays.') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="relative bg-offwhite-base font-body-md text-body-md text-on-surface antialiased min-h-screen overflow-x-hidden flex flex-col">
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-32 -left-20 w-[540px] h-[540px] rounded-full bg-ocean-base/15 blur-[80px]"></div>
        <div class="absolute top-1/3 -right-32 w-[600px] h-[600px] rounded-full bg-ocean-light/10 blur-[80px]"></div>
        <div class="absolute -bottom-24 left-1/3 w-[480px] h-[480px] rounded-full bg-coral-base/10 blur-[80px]"></div>
    </div>

    @php
        $authUser = auth()->user();
        $isAdmin = $authUser && method_exists($authUser, 'hasRole') ? $authUser->hasRole('admin') : false;
        $isBuyer = $authUser && method_exists($authUser, 'hasRole') ? $authUser->hasRole('buyer') : (bool) $authUser;
        $navLink = 'text-on-surface-variant hover:text-navy-base font-label-pill text-label-pill transition-colors';
        $navActive = 'bg-primary-container text-on-primary px-space-md py-space-xs rounded-full font-label-pill text-label-pill transition-colors';
    @endphp

    <header class="fixed top-4 left-0 right-0 z-50 px-margin-sm lg:px-margin pointer-events-none">
        <div class="max-w-7xl mx-auto">
            <div class="h-20 w-full rounded-full bg-offwhite-light/80 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] px-6 flex items-center justify-between pointer-events-auto border border-offwhite-light/90">
                <a href="{{ url('/') }}" class="flex items-center gap-space-md">
                    <img alt="Blue Rent Logo" class="h-9 w-9 rounded-full object-contain bg-offwhite-base p-1" src="{{ asset('images/logos/blue-rent.png') }}">
                    <span class="font-headline-sm text-headline-sm text-navy-base tracking-tight">Blue Rent</span>
                </a>

                <nav class="hidden lg:flex items-center gap-space-lg">
                    <a href="{{ url('/') }}" class="{{ request()->is('/') ? $navActive : $navLink }}">Home</a>
                    <a href="{{ url('/rooms') }}" class="{{ request()->is('rooms*') ? $navActive : $navLink }}">Explore Rooms</a>
                    <a href="{{ url('/reserve') }}" class="{{ request()->is('reserve*') ? $navActive : $navLink }}">Reserve Now</a>
                    <a href="{{ url('/booking') }}" class="{{ request()->is('booking*') ? $navActive : $navLink }}">Check Booking</a>
                    @auth
                        @if($isBuyer && !$isAdmin)
                            <a href="{{ url('/my-bookings') }}" class="{{ request()->is('my-bookings*') ? $navActive : $navLink }}">My Bookings</a>
                        @endif
                    @endauth
                </nav>

                <div class="flex items-center gap-space-sm">
                    @guest
                        <a href="{{ url('/register') }}" class="hidden sm:inline-flex items-center justify-center font-label-pill text-label-pill h-10 px-space-lg rounded-full bg-offwhite-base border border-offwhite-dark text-navy-base hover:border-ocean-base transition-all">Register</a>
                        <a href="{{ url('/login') }}" class="inline-flex items-center justify-center font-label-pill text-label-pill h-10 px-space-lg rounded-full bg-coral-base text-offwhite-light hover:bg-coral-dark transition-all shadow-[0_1px_8px_rgba(0,0,0,0.04)]">Login</a>
                    @else
                        @if($isAdmin)
                            <a href="{{ url('/admin') }}" class="hidden sm:inline-flex items-center justify-center font-label-pill text-label-pill h-10 px-space-lg rounded-full bg-offwhite-base border border-offwhite-dark text-navy-base hover:border-ocean-base transition-all">Admin PMS</a>
                        @else
                            <a href="{{ url('/my-bookings') }}" class="hidden sm:inline-flex items-center justify-center font-label-pill text-label-pill h-10 px-space-lg rounded-full bg-offwhite-base border border-offwhite-dark text-navy-base hover:border-ocean-base transition-all">My Bookings</a>
                            <span class="hidden md:inline-flex items-center px-3 py-1 rounded-full bg-surface-container-low border border-offwhite-dark font-label-pill text-[12px] text-navy-base max-w-[160px] truncate">{{ $authUser->name }}</span>
                        @endif
                        <form method="POST" action="{{ url('/logout') }}" class="inline-flex">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center font-label-pill text-label-pill h-10 px-space-lg rounded-full bg-coral-base text-offwhite-light hover:bg-coral-dark transition-all shadow-[0_1px_8px_rgba(0,0,0,0.04)]">Logout</button>
                        </form>
                    @endguest
                    <button type="button" id="mobile-nav-toggle" onclick="(function(){var el=document.getElementById('mobile-guest-nav'); if(el){el.classList.toggle('hidden');}})()" class="lg:hidden w-10 h-10 rounded-full flex items-center justify-center text-navy-base hover:bg-surface-container-high transition-colors" aria-label="Open menu">
                        <span class="material-symbols-outlined text-[22px]">menu</span>
                    </button>
                </div>
            </div>

            <div id="mobile-guest-nav" class="hidden lg:hidden mt-2 rounded-lg bg-offwhite-light/95 backdrop-blur-xl border border-offwhite-dark p-4 shadow-xl pointer-events-auto flex flex-col gap-2">
                <a href="{{ url('/') }}" class="px-4 py-2.5 rounded-full font-label-pill text-navy-base hover:bg-surface-container-low">Home</a>
                <a href="{{ url('/rooms') }}" class="px-4 py-2.5 rounded-full font-label-pill text-navy-base hover:bg-surface-container-low">Explore Rooms</a>
                <a href="{{ url('/reserve') }}" class="px-4 py-2.5 rounded-full font-label-pill text-navy-base hover:bg-surface-container-low">Reserve Now</a>
                <a href="{{ url('/booking') }}" class="px-4 py-2.5 rounded-full font-label-pill text-navy-base hover:bg-surface-container-low">Check Booking</a>
                @guest
                    <a href="{{ url('/login') }}" class="px-4 py-2.5 rounded-full font-label-pill text-navy-base hover:bg-surface-container-low">Login</a>
                    <a href="{{ url('/register') }}" class="px-4 py-2.5 rounded-full font-label-pill text-coral-base hover:bg-surface-container-low">Register</a>
                @else
                    @if($isAdmin)
                        <a href="{{ url('/admin') }}" class="px-4 py-2.5 rounded-full font-label-pill text-navy-base hover:bg-surface-container-low">Admin PMS</a>
                    @else
                        <a href="{{ url('/my-bookings') }}" class="px-4 py-2.5 rounded-full font-label-pill text-navy-base hover:bg-surface-container-low">My Bookings</a>
                    @endif
                    <form method="POST" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-2.5 rounded-full font-label-pill text-coral-base hover:bg-surface-container-low">Logout</button>
                    </form>
                @endguest
            </div>
        </div>
    </header>

    <main class="relative z-10 w-full pt-24 flex-1 max-w-7xl mx-auto px-margin-sm lg:px-margin">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <footer class="relative z-10 w-full mt-margin-lg bg-surface-container-lowest/80 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] border-t border-offwhite-dark/60">
        <div class="max-w-7xl mx-auto px-margin-sm lg:px-margin py-margin-lg flex flex-col md:flex-row items-center justify-between gap-space-md">
            <div class="flex items-center gap-space-md">
                <img alt="Blue Rent Logo" class="h-7 w-7 rounded-full object-contain bg-offwhite-base p-0.5" src="{{ asset('images/logos/blue-rent.png') }}">
                <span class="font-headline-sm text-headline-sm text-navy-base">Blue Rent</span>
                <span class="font-body-sm text-body-sm text-on-surface-variant ml-space-sm">Boutique Hospitality &amp; Property Portals</span>
            </div>
            <div class="flex items-center gap-space-lg font-body-sm text-body-sm text-on-surface-variant flex-wrap justify-center">
                <a class="hover:text-navy-base transition-colors" href="{{ url('/rooms') }}">Explore Rooms</a>
                <a class="hover:text-navy-base transition-colors" href="{{ url('/reserve') }}">Reserve</a>
                <a class="hover:text-navy-base transition-colors" href="{{ url('/booking') }}">Check Booking</a>
                <a class="hover:text-navy-base transition-colors" href="{{ url('/my-bookings') }}">My Bookings</a>
                <a class="hover:text-coral-base font-semibold transition-colors" href="{{ url('/admin') }}">Admin PMS</a>
            </div>
            <div class="font-data-mono text-data-mono text-on-surface-variant">© 2026 Blue Rent Living. All rights reserved.</div>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
