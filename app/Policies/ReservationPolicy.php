<?php

namespace App\Policies;

class ReservationPolicy extends BasePermissionPolicy
{
    protected function module(): string
    {
        return 'reservations';
    }
}
