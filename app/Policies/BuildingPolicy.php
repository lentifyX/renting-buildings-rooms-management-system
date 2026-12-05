<?php

namespace App\Policies;

class BuildingPolicy extends BasePermissionPolicy
{
    protected function module(): string
    {
        return 'buildings';
    }
}
