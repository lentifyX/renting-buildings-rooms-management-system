<?php

namespace App\Policies;

class RolePolicy extends BasePermissionPolicy
{
    protected function module(): string
    {
        return 'roles';
    }
}
