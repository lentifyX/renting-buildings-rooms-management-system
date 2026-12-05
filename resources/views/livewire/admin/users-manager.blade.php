<div class="flex flex-col gap-space-lg pb-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-space-md">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-ocean-base"></span>
                <span class="font-label-eyebrow uppercase text-ocean-base tracking-wider">ACCESS &amp; ROLES</span>
            </div>
            <h1 class="font-headline-lg text-navy-base font-bold">Users &amp; Role Management</h1>
            <p class="font-body-md text-navy-light">Manage system accounts with strictly enforced 2-role access (`admin` and `buyer`).</p>
        </div>

        <div class="inline-flex items-center gap-1 p-1 rounded-full bg-offwhite-light/85 border border-offwhite-dark">
            <button
                type="button"
                wire:click="$set('roleFilter', 'all')"
                class="px-4 py-1.5 rounded-full font-label-pill text-xs transition-colors {{ $roleFilter === 'all' ? 'bg-ocean-base text-on-primary' : 'text-navy-light hover:text-navy-base' }}"
            >
                All
            </button>
            <button
                type="button"
                wire:click="$set('roleFilter', 'admin')"
                class="px-4 py-1.5 rounded-full font-label-pill text-xs transition-colors {{ $roleFilter === 'admin' ? 'bg-ocean-base text-on-primary' : 'text-navy-light hover:text-navy-base' }}"
            >
                Admin
            </button>
            <button
                type="button"
                wire:click="$set('roleFilter', 'buyer')"
                class="px-4 py-1.5 rounded-full font-label-pill text-xs transition-colors {{ $roleFilter === 'buyer' ? 'bg-ocean-base text-on-primary' : 'text-navy-light hover:text-navy-base' }}"
            >
                Buyer
            </button>
        </div>
    </div>

    @if ($toastMessage)
        <div class="rounded-full bg-navy-dark text-on-primary px-5 py-3 flex items-center justify-between shadow-lg">
            <span class="font-body-sm">{{ $toastMessage }}</span>
            <button type="button" wire:click="$set('toastMessage', null)" class="text-xs font-bold">✕</button>
        </div>
    @endif

    @error('delete')
        <div class="rounded-2xl bg-coral-base/10 border border-coral-base/30 px-4 py-3 text-body-sm text-coral-dark">
            {{ $message }}
        </div>
    @enderror

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark glass-card-shadow overflow-hidden">
            <div class="w-full overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container-low/60 border-b border-offwhite-dark font-label-eyebrow text-[11px] text-navy-light uppercase">
                            <th class="py-3 px-4">User</th>
                            <th class="py-3 px-4">Role</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-offwhite-dark/60 font-body-sm">
                        @forelse ($users as $user)
                            @php
                                $userRole = $user->roles->first()?->name ?? 'buyer';
                                $isSelf = auth()->id() === $user->id;
                            @endphp
                            <tr class="hover:bg-ocean-base/5">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-navy-base">{{ $user->name }}</div>
                                    <div class="text-xs text-navy-light">
                                        {{ $user->email }}
                                        @if ($user->phone)
                                            · {{ $user->phone }}
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if ($userRole === 'admin')
                                        <span class="px-3 py-1 rounded-full font-label-pill text-xs uppercase bg-coral-base text-offwhite-light">admin</span>
                                    @else
                                        <span class="px-3 py-1 rounded-full font-label-pill text-xs uppercase bg-ocean-base/10 text-ocean-base">buyer</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
                                    <button
                                        type="button"
                                        wire:click="edit({{ $user->id }})"
                                        class="px-3 py-1 rounded-full bg-offwhite-base border border-offwhite-dark text-navy-base hover:border-ocean-base font-label-pill text-xs transition-colors"
                                    >
                                        Edit
                                    </button>
                                    @if (! $isSelf)
                                        <button
                                            type="button"
                                            wire:click="deleteUser({{ $user->id }})"
                                            wire:confirm="Delete user {{ $user->name }}?"
                                            class="px-3 py-1 rounded-full bg-offwhite-base border border-offwhite-dark text-coral-dark hover:bg-coral-base hover:text-offwhite-light font-label-pill text-xs transition-colors"
                                        >
                                            Delete
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 px-4 text-center text-navy-light">
                                    No users found for the selected filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <form wire:submit="save" class="lg:col-span-5 rounded-2xl bg-offwhite-light/85 backdrop-blur-xl border border-offwhite-dark glass-card-shadow p-6 flex flex-col gap-4">
            <div class="flex items-center justify-between">
                <h2 class="font-headline-sm text-navy-base font-bold">
                    {{ $editingId ? 'Edit Account' : 'Create Account' }}
                </h2>
                @if ($editingId)
                    <button
                        type="button"
                        wire:click="resetForm"
                        class="text-xs font-semibold text-ocean-base hover:text-ocean-dark transition-colors"
                    >
                        Cancel Edit
                    </button>
                @endif
            </div>

            <div class="flex flex-col gap-1">
                <label for="uf-name" class="font-label-pill text-xs text-navy-base">Full Name *</label>
                <input
                    id="uf-name"
                    type="text"
                    wire:model="name"
                    required
                    class="w-full px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('name') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="uf-email" class="font-label-pill text-xs text-navy-base">Email Address *</label>
                <input
                    id="uf-email"
                    type="email"
                    wire:model="email"
                    required
                    class="w-full px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('email') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="uf-phone" class="font-label-pill text-xs text-navy-base">Phone Number</label>
                <input
                    id="uf-phone"
                    type="text"
                    wire:model="phone"
                    placeholder="+62 812-3456-7890"
                    class="w-full px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('phone') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="uf-role" class="font-label-pill text-xs text-navy-base">Role *</label>
                <select
                    id="uf-role"
                    wire:model="role"
                    class="w-full px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base text-sm focus:outline-none focus:border-ocean-base"
                >
                    <option value="admin">Admin (Full PMS Access)</option>
                    <option value="buyer">Buyer (Member Portal &amp; Saved Bookings)</option>
                </select>
                @error('role') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="uf-password" class="font-label-pill text-xs text-navy-base">
                    Password {{ $editingId ? '(Leave blank to keep current password)' : '*' }}
                </label>
                <input
                    id="uf-password"
                    type="password"
                    wire:model="password"
                    {{ $editingId ? '' : 'required' }}
                    placeholder="{{ $editingId ? 'Leave blank to keep unchanged' : 'Min. 8 characters' }}"
                    class="w-full px-4 py-2.5 rounded-xl bg-offwhite-base border border-offwhite-dark text-navy-base text-sm focus:outline-none focus:border-ocean-base"
                >
                @error('password') <span class="text-xs text-coral-dark">{{ $message }}</span> @enderror
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-full bg-coral-base hover:bg-coral-dark text-offwhite-light font-label-pill text-xs font-bold coral-cta-shadow transition-colors"
                >
                    {{ $editingId ? 'Update Account' : 'Save Account' }}
                </button>
            </div>
        </form>
    </div>
</div>
