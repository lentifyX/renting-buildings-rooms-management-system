<?php

namespace App\Policies;

class RoomPolicy extends BasePermissionPolicy
{
    protected function module(): string
    {
        return 'rooms';
    }
}
