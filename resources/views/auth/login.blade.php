@component('layouts.guest', ['title' => 'Masuk - Blue Rent'])
    <div class="w-full max-w-md mx-auto py-8">
        <div class="rounded-card bg-surface-container-lowest/90 backdrop-blur-xl border border-offwhite-dark p-space-lg md:p-space-xl glass-card-shadow">
            <div class="text-center mb-space-lg">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-ocean-light/20 text-ocean-dark font-label-eyebrow text-label-eyebrow uppercase">
                    <span class="w-1.5 h-1.5 rounded-full bg-ocean-base"></span>
                    Portal Terpadu
                </span>
                <h1 class="mt-space-sm font-headline-lg text-headline-md md:text-headline-lg text-navy-base">
                    Masuk ke Akun Anda
                </h1>
                <p class="mt-space-xs text-body-sm text-navy-light">
                    Gunakan email dan kata sandi terdaftar untuk melanjutkan ke halaman Anda.
                </p>
            </div>

            @if (session('status'))
                <div class="mb-space-md rounded-2xl bg-ocean-light/15 border border-ocean-base/30 px-4 py-3 text-body-sm text-ocean-dark">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-space-md rounded-2xl bg-coral-base/10 border border-coral-base/30 px-4 py-3 text-body-sm text-coral-dark">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-space-md">
                @csrf

                <div>
                    <label for="email" class="block font-body-sm text-navy-base mb-1.5">
                        Email
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="nama@contoh.com"
                        class="w-full h-11 px-4 rounded-xl bg-offwhite-light text-navy-base placeholder:text-navy-light/60 glass-input-box focus:outline-none focus:border-ocean-base focus:ring-2 focus:ring-ocean-base/20 transition-colors"
                    >
                </div>

                <div>
                    <label for="password" class="block font-body-sm text-navy-base mb-1.5">
                        Kata Sandi
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        class="w-full h-11 px-4 rounded-xl bg-offwhite-light text-navy-base placeholder:text-navy-light/60 glass-input-box focus:outline-none focus:border-ocean-base focus:ring-2 focus:ring-ocean-base/20 transition-colors"
                    >
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-body-sm text-navy-light cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            {{ old('remember') ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-offwhite-dark text-ocean-base focus:ring-ocean-base/30"
                        >
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full h-11 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-label-pill transition-colors coral-cta-shadow"
                >
                    Masuk
                </button>
            </form>

            <div class="mt-space-lg pt-space-md border-t border-offwhite-dark text-center">
                <p class="text-body-sm text-navy-light">
                    Belum memiliki akun?
                    <a href="{{ route('register') }}" class="font-semibold text-ocean-base hover:text-ocean-dark transition-colors">
                        Daftar sekarang
                    </a>
                </p>
            </div>
        </div>
    </div>
@endcomponent
