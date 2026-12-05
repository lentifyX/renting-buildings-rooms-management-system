<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_code',
        'room_id',
        'status_id',
        'user_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'guests_count',
        'check_in_date',
        'check_out_date',
        'check_in_time',
        'nights',
        'base_amount',
        'price',
        'notes',
    ];

    protected $casts = [
        'room_id' => 'integer',
        'status_id' => 'integer',
        'user_id' => 'integer',
        'guests_count' => 'integer',
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'nights' => 'integer',
        'base_amount' => 'decimal:2',
        'price' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation) {
            if (empty($reservation->booking_code)) {
                $reservation->booking_code = self::generateBookingCode();
            }
        });
    }

    public static function generateBookingCode(): string
    {
        $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $digits = '0123456789';
        $all = $letters . $digits;

        do {
            $chars = [
                $letters[random_int(0, strlen($letters) - 1)],
                $digits[random_int(0, strlen($digits) - 1)],
            ];

            for ($i = 0; $i < 3; $i++) {
                $chars[] = $all[random_int(0, strlen($all) - 1)];
            }

            shuffle($chars);
            $code = implode('', $chars);
        } while (self::where('booking_code', $code)->exists());

        return $code;
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
