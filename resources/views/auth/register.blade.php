@component('layouts.guest', ['title' => 'Daftar Akun - Blue Rent'])
    <div class="w-full max-w-md mx-auto py-8">
        <div class="rounded-card bg-surface-container-lowest/90 backdrop-blur-xl border border-offwhite-dark p-space-lg md:p-space-xl glass-card-shadow">
            <div class="text-center mb-space-lg">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-ocean-light/20 text-ocean-dark font-label-eyebrow text-label-eyebrow uppercase">
                    <span class="w-1.5 h-1.5 rounded-full bg-ocean-base"></span>
                    Pendaftaran Akun
                </span>
                <h1 class="mt-space-sm font-headline-lg text-headline-md md:text-headline-lg text-navy-base">
                    Buat Akun Baru
                </h1>
                <p class="mt-space-xs text-body-sm text-navy-light">
                    Lengkapi data di bawah ini untuk memesan dan mengelola reservasi ruangan Anda.
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-space-md rounded-2xl bg-coral-base/10 border border-coral-base/30 px-4 py-3 text-body-sm text-coral-dark">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.submit') }}" class="space-y-space-md">
                @csrf

                <div>
                    <label for="name" class="block font-body-sm text-navy-base mb-1.5">
                        Nama Lengkap
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Nama lengkap Anda"
                        class="w-full h-11 px-4 rounded-xl bg-offwhite-light text-navy-base placeholder:text-navy-light/60 glass-input-box focus:outline-none focus:border-ocean-base focus:ring-2 focus:ring-ocean-base/20 transition-colors"
                    >
                </div>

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
                        autocomplete="email"
                        placeholder="nama@contoh.com"
                        class="w-full h-11 px-4 rounded-xl bg-offwhite-light text-navy-base placeholder:text-navy-light/60 glass-input-box focus:outline-none focus:border-ocean-base focus:ring-2 focus:ring-ocean-base/20 transition-colors"
                    >
                </div>

                <div>
                    <label for="phone" class="block font-body-sm text-navy-base mb-1.5">
                        Nomor HP
                    </label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone') }}"
                        required
                        autocomplete="tel"
                        placeholder="+62 812-3456-7890"
                        class="w-full h-11 px-4 rounded-xl bg-offwhite-light text-navy-base placeholder:text-navy-light/60 glass-input-box focus:outline-none focus:border-ocean-base focus:ring-2 focus:ring-ocean-base/20 transition-colors"
                    >
                </div>

                <div>
                    <label for="password" class="block font-body-sm text-navy-base mb-1.5">
                        Password
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        class="w-full h-11 px-4 rounded-xl bg-offwhite-light text-navy-base placeholder:text-navy-light/60 glass-input-box focus:outline-none focus:border-ocean-base focus:ring-2 focus:ring-ocean-base/20 transition-colors"
                    >
                </div>

                <div>
                    <label for="password_confirmation" class="block font-body-sm text-navy-base mb-1.5">
                        Konfirmasi Password
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi password"
                        class="w-full h-11 px-4 rounded-xl bg-offwhite-light text-navy-base placeholder:text-navy-light/60 glass-input-box focus:outline-none focus:border-ocean-base focus:ring-2 focus:ring-ocean-base/20 transition-colors"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full h-11 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-label-pill transition-colors coral-cta-shadow"
                >
                    Daftar Akun
                </button>
            </form>

            <div class="mt-space-lg pt-space-md border-t border-offwhite-dark text-center">
                <p class="text-body-sm text-navy-light">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-semibold text-ocean-base hover:text-ocean-dark transition-colors">
                        Masuk di sini
                    </a>
                </p>
            </div>
        </div>
    </div>
@endcomponent
