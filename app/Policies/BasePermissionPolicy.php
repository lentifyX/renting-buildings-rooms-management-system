<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class BasePermissionPolicy
{
    abstract protected function module(): string;

    protected function allowed(User $user, string $action): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->can("{$this->module()}-{$action}");
    }

    public function viewAny(User $user): bool
    {
        return $this->allowed($user, 'view');
    }

    public function view(User $user, Model $model): bool
    {
        return $this->allowed($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allowed($user, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allowed($user, 'update');
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allowed($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allowed($user, 'delete');
    }
}
