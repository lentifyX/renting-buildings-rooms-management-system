<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'building_id',
        'number',
        'name',
        'floor',
        'people_number',
        'room_price',
        'size_sqm',
        'bed_type',
        'description',
        'image',
        'is_available',
    ];

    protected $casts = [
        'building_id' => 'integer',
        'number' => 'integer',
        'floor' => 'integer',
        'people_number' => 'integer',
        'room_price' => 'decimal:2',
        'size_sqm' => 'integer',
        'is_available' => 'boolean',
    ];

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function getDisplayTitleAttribute(): string
    {
        return $this->name ?: "Room {$this->number}";
    }
}
