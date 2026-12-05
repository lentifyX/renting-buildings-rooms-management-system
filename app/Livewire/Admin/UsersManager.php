<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('layouts.admin')]
class UsersManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $role = 'buyer';

    public string $roleFilter = 'all';

    public ?string $toastMessage = null;

    public function edit(int $id): void
    {
        $user = User::with('roles')->findOrFail($id);
        $this->editingId = $user->id;
        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) ($user->phone ?? '');
        $this->password = '';
        $this->role = $user->roles->first()?->name ?? 'buyer';
        $this->resetValidation();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'phone', 'password']);
        $this->role = 'buyer';
        $this->resetValidation();
    }

    public function save(): void
    {
        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId),
            ],
            'phone' => ['nullable', 'string', 'min:8', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'role' => ['required', 'in:admin,buyer'],
            'password' => $this->editingId ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
        ];

        $validated = $this->validate($rules);

        Role::findOrCreate($validated['role'], 'web');

        if ($this->editingId) {
            $user = User::findOrFail($this->editingId);
            $payload = [
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
            ];

            if (filled($validated['password'] ?? null)) {
                $payload['password'] = Hash::make($validated['password']);
            }

            $user->update($payload);
            $user->syncRoles([$validated['role']]);
            $this->toastMessage = "User {$user->name} updated.";
        } else {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(),
            ]);
            $user->syncRoles([$validated['role']]);
            $this->toastMessage = "User {$user->name} created.";
        }

        $this->resetForm();
    }

    public function deleteUser(int $id): void
    {
        if (auth()->id() === $id) {
            $this->addError('delete', 'You cannot delete your own active admin account.');

            return;
        }

        $user = User::findOrFail($id);
        $name = $user->name;
        $user->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->toastMessage = "User {$name} removed.";
    }

    public function render()
    {
        $query = User::with('roles')->orderBy('id');

        if (in_array($this->roleFilter, ['admin', 'buyer'], true)) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $this->roleFilter));
        }

        return view('livewire.admin.users-manager', [
            'users' => $query->get(),
        ]);
    }
}
