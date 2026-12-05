<div class="flex flex-col gap-space-lg pb-12 max-w-4xl">
    <div>
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-ocean-base"></span>
            <span class="font-label-eyebrow uppercase text-ocean-base tracking-wider">CONFIGURATION</span>
        </div>
        <h1 class="font-headline-lg text-navy-base font-bold">PMS &amp; Portal Settings</h1>
        <p class="font-body-md text-navy-light">Configure storefront branding, currency, tax rate, check-in/out schedule, and contact info.</p>
    </div>

    @if ($toastMessage)
        <div class="rounded-full bg-navy-dark text-on-primary px-5 py-3 flex items-center justify-between shadow-lg">
            <span class="font-body-sm">{{ $toastMessage }}</span>
            <button type="button" wire:click="$set('toastMessage', null)" class="text-xs font-bold">✕</button>
        </div>
    @endif

    <form wire:submit="save" class="rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark glass-card-shadow p-7 flex flex-col gap-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="flex flex-col gap-1.5">
                <label for="set-brand-name" class="font-label-pill text-xs text-navy-base">Brand Name *</label>
                <input
                    id="set-brand-name"
                    type="text"
                    wire:model="brand_name"
                    required
                    class="px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('brand_name') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="set-currency" class="font-label-pill text-xs text-navy-base">Currency Symbol *</label>
                <input
                    id="set-currency"
                    type="text"
                    wire:model="currency_symbol"
                    required
                    class="px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base font-data-mono text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('currency_symbol') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="set-tagline" class="font-label-pill text-xs text-navy-base">Hero Tagline *</label>
            <input
                id="set-tagline"
                type="text"
                wire:model="tagline"
                required
                class="px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base text-sm focus:outline-none focus:border-ocean-base"
            >
            @error('tagline') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="flex flex-col gap-1.5">
                <label for="set-tax-rate" class="font-label-pill text-xs text-navy-base">Hospitality Tax Rate (%)</label>
                <input
                    id="set-tax-rate"
                    type="number"
                    step="0.1"
                    min="0"
                    max="100"
                    wire:model="tax_rate"
                    required
                    class="px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base font-data-mono text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('tax_rate') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="set-check-in" class="font-label-pill text-xs text-navy-base">Default Check-In Time</label>
                <input
                    id="set-check-in"
                    type="text"
                    wire:model="default_check_in_time"
                    required
                    class="px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base font-data-mono text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('default_check_in_time') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="set-check-out" class="font-label-pill text-xs text-navy-base">Default Check-Out Time</label>
                <input
                    id="set-check-out"
                    type="text"
                    wire:model="default_check_out_time"
                    required
                    class="px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base font-data-mono text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('default_check_out_time') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="flex flex-col gap-1.5">
                <label for="set-email" class="font-label-pill text-xs text-navy-base">Contact Email *</label>
                <input
                    id="set-email"
                    type="email"
                    wire:model="contact_email"
                    required
                    class="px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('contact_email') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="set-phone" class="font-label-pill text-xs text-navy-base">Contact Phone *</label>
                <input
                    id="set-phone"
                    type="text"
                    wire:model="contact_phone"
                    required
                    class="px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base font-data-mono text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('contact_phone') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="flex justify-end pt-3 border-t border-offwhite-dark">
            <button
                type="submit"
                class="px-7 py-3 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-xs font-bold coral-cta-shadow flex items-center gap-2 transition-colors"
            >
                <span class="material-symbols-outlined text-[18px]">save</span>
                <span>Save Configuration</span>
            </button>
        </div>
    </form>
</div>
