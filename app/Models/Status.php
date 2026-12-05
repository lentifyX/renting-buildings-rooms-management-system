<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    use HasFactory;

    public const PENDING = 'Pending';
    public const CONFIRMED = 'Confirmed';
    public const CHECKED_IN = 'Checked In';
    public const COMPLETED = 'Completed';
    public const CANCELLED = 'Cancelled';

    protected $fillable = [
        'status',
        'color',
    ];

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
