<?php

namespace App\Policies;

class PermissionPolicy extends BasePermissionPolicy
{
    protected function module(): string
    {
        return 'permissions';
    }
}
