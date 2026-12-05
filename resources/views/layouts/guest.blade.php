<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Blue Rent' }}</title>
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
    $isAdmin = $authUser && method_exists($authUser, 'hasRole') ? $authUser->hasRole('admin') : false;
@endphp
<div class="min-h-screen flex flex-col">
    <header class="fixed top-0 left-0 right-0 z-50 w-full bg-offwhite-light/75 backdrop-blur-xl border-b border-offwhite-light/20">
        <div class="w-full px-6 md:px-12 py-4 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <div class="text-ocean-base">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                        <path d="M13.8261 30.5736C16.7203 29.8826 20.2244 29.4783 24 29.4783C27.7756 29.4783 31.2797 29.8826 34.1739 30.5736C36.9144 31.2278 39.9967 32.7669 41.3563 33.8352L24.8486 7.36089C24.4571 6.73303 23.5429 6.73303 23.1514 7.36089L6.64374 33.8352C8.00331 32.7669 11.0856 31.2278 13.8261 30.5736Z" fill="currentColor"></path>
                        <path d="M39.5563 34.4511L24.8486 10.8886C24.4571 10.2607 23.5429 10.2607 23.1514 10.8886L8.44365 34.4511C8.30347 34.6758 8.25 34.929 8.25 35.1823C8.25 37.6833 15.2583 41.3874 24 41.3874C32.7417 41.3874 39.75 37.6833 39.75 35.1823C39.75 34.929 39.6965 34.6758 39.5563 34.4511Z" fill="currentColor" fill-opacity="0.5"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-navy-base font-headline-lg text-xl tracking-tight leading-none">Blue Rent</h2>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-ocean-base"></span>
                        <span class="font-label-eyebrow text-[10px] text-navy-light tracking-wider uppercase">Online</span>
                    </div>
                </div>
            </a>
            <div class="hidden md:flex items-center gap-6 lg:gap-8">
                <a class="font-label-pill text-label-pill text-navy-base hover:text-ocean-base transition-colors {{ request()->routeIs('home') ? 'text-ocean-base' : '' }}" href="{{ route('home') }}">Home</a>
                <a class="font-label-pill text-label-pill text-navy-base hover:text-ocean-base transition-colors {{ request()->routeIs('rooms') ? 'text-ocean-base' : '' }}" href="{{ route('rooms') }}">Rooms</a>
                <a class="font-label-pill text-label-pill text-navy-base hover:text-ocean-base transition-colors {{ request()->routeIs('booking.lookup') ? 'text-ocean-base' : '' }}" href="{{ route('booking.lookup') }}">Track Booking</a>
            </div>
            <div class="hidden md:flex items-center gap-4">
                @auth
                    @if($isAdmin)
                        <a href="{{ url('/admin') }}" class="h-9 px-5 rounded-full bg-ocean-base hover:bg-ocean-dark text-offwhite-light text-sm font-semibold flex items-center transition-colors">Admin PMS</a>
                    @else
                        <a href="{{ url('/my-bookings') }}" class="h-9 px-5 rounded-full bg-offwhite-base border border-offwhite-dark text-navy-base hover:border-ocean-base text-sm font-medium flex items-center transition-colors">My Bookings</a>
                    @endif
                    <form method="POST" action="{{ url('/logout') }}" class="inline">@csrf<button type="submit" class="h-9 px-5 rounded-full bg-offwhite-light text-navy-base hover:bg-coral-base hover:text-offwhite-light text-sm font-medium border border-offwhite-dark transition-colors">Logout</button></form>
                @else
                    <a href="{{ route('login') }}" class="h-9 px-5 rounded-full bg-offwhite-light text-navy-base hover:bg-offwhite-base text-sm font-medium flex items-center transition-colors border border-offwhite-dark">Log In</a>
                    <a href="{{ route('register') }}" class="h-9 px-6 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light text-sm font-medium flex items-center transition-colors shadow-sm coral-cta-shadow">Register</a>
                @endauth
            </div>
            <button id="guest-mobile-toggle" type="button" class="md:hidden flex items-center justify-center w-10 h-10 rounded-full bg-offwhite-light text-navy-base border border-offwhite-dark" aria-label="Menu">
                <span class="material-symbols-outlined">menu</span>
            </button>
        </div>
        <div id="guest-mobile-menu" class="md:hidden hidden border-t border-offwhite-dark bg-offwhite-light/95 px-6 py-4 flex flex-col gap-3">
            <a class="font-label-pill text-navy-base" href="{{ route('home') }}">Home</a>
            <a class="font-label-pill text-navy-base" href="{{ route('rooms') }}">Rooms</a>
            <a class="font-label-pill text-navy-base" href="{{ route('booking.lookup') }}">Track Booking</a>
            @auth
                @if($isAdmin)
                    <a class="font-label-pill text-navy-base" href="{{ url('/admin') }}">Admin PMS</a>
                @else
                    <a class="font-label-pill text-navy-base" href="{{ url('/my-bookings') }}">My Bookings</a>
                @endif
                <form method="POST" action="{{ url('/logout') }}">@csrf<button type="submit" class="font-label-pill text-navy-base text-left">Logout</button></form>
            @else
                <a class="font-label-pill text-navy-base" href="{{ route('login') }}">Log In</a>
                <a class="font-label-pill text-coral-base" href="{{ route('register') }}">Register</a>
            @endauth
        </div>
    </header>
    <main class="flex-grow pt-28 md:pt-32 pb-24 px-6 md:px-12 lg:px-24 flex flex-col items-center bg-offwhite-base">
        <div class="w-full max-w-7xl mx-auto">
            {{ $slot }}
        </div>
    </main>
    <footer class="w-full bg-offwhite-base border-t border-offwhite-dark/40 py-12 px-6 md:px-12 lg:px-24">
        <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-4 gap-12">
            <div class="col-span-1 md:col-span-2 flex flex-col gap-4">
                <div class="flex items-center gap-2">
                    <div class="text-ocean-base">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg"><path d="M13.8261 30.5736C16.7203 29.8826 20.2244 29.4783 24 29.4783C27.7756 29.4783 31.2797 29.8826 34.1739 30.5736C36.9144 31.2278 39.9967 32.7669 41.3563 33.8352L24.8486 7.36089C24.4571 6.73303 23.5429 6.73303 23.1514 7.36089L6.64374 33.8352C8.00331 32.7669 11.0856 31.2278 13.8261 30.5736Z" fill="currentColor"></path></svg>
                    </div>
                    <span class="text-navy-base font-headline-lg text-xl">Blue Rent</span>
                </div>
                <p class="text-navy-light text-sm max-w-sm leading-relaxed">Blue Rent is a web-based property booking platform that lets guests browse verified buildings, check room availability, compare details, and confirm stays in a guided flow.</p>
                <p class="text-navy-light/70 text-xs mt-4">© {{ date('Y') }} Blue Rent. All rights reserved.</p>
            </div>
            <div class="flex flex-col gap-4">
                <h4 class="text-navy-base font-label-eyebrow text-sm tracking-widest uppercase">Explore</h4>
                <div class="flex flex-col gap-3">
                    <a class="text-navy-light hover:text-ocean-base text-sm transition-colors" href="{{ route('home') }}">Home</a>
                    <a class="text-navy-light hover:text-ocean-base text-sm transition-colors" href="{{ route('rooms') }}">Rooms</a>
                    <a class="text-navy-light hover:text-ocean-base text-sm transition-colors" href="{{ route('booking.lookup') }}">Track Booking</a>
                </div>
            </div>
            <div class="flex flex-col gap-4">
                <h4 class="text-navy-base font-label-eyebrow text-sm tracking-widest uppercase">Account</h4>
                <div class="flex flex-col gap-3">
                    @auth
                        @if(!$isAdmin)<a class="text-navy-light hover:text-ocean-base text-sm transition-colors" href="{{ url('/my-bookings') }}">My Bookings</a>@endif
                        <a class="text-navy-light hover:text-ocean-base text-sm transition-colors" href="{{ url('/admin') }}">Admin</a>
                    @else
                        <a class="text-navy-light hover:text-ocean-base text-sm transition-colors" href="{{ route('login') }}">Log In</a>
                        <a class="text-navy-light hover:text-ocean-base text-sm transition-colors" href="{{ route('register') }}">Register</a>
                    @endauth
                </div>
            </div>
        </div>
    </footer>
</div>
@livewireScripts
<script>
(function() {
    var btn = document.getElementById('guest-mobile-toggle');
    var menu = document.getElementById('guest-mobile-menu');
    if (btn && menu) {
        btn.addEventListener('click', function() { menu.classList.toggle('hidden'); });
    }
})();
</script>
</body>
</html>
