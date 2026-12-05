<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    public const PUBLIC_DEFAULTS = [
        'brand_name' => 'Blue Rent',
        'tagline' => 'Refined building & room stays designed for effortless comfort.',
        'currency_symbol' => '$',
        'tax_rate' => '0',
        'default_check_in_time' => '14:00',
        'default_check_out_time' => '12:00',
        'contact_email' => 'concierge@bluerent.test',
        'contact_phone' => '+1 (555) 234-8910',
    ];

    protected $fillable = [
        'key',
        'value',
    ];

    public static function validationRules(): array
    {
        return [
            'brand_name' => ['required', 'string', 'max:100'],
            'tagline' => ['required', 'string', 'max:255'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_check_in_time' => ['required', 'string', 'max:20'],
            'default_check_out_time' => ['required', 'string', 'max:20'],
            'contact_email' => ['required', 'email', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:50'],
        ];
    }

    public static function publicValues(): array
    {
        $values = [];

        foreach (self::PUBLIC_DEFAULTS as $key => $default) {
            $raw = self::getValue($key, $default);
            if ($key === 'tax_rate') {
                $num = (float) $raw;
                $values[$key] = fmod($num, 1.0) === 0.0 ? (int) $num : $num;
            } else {
                $values[$key] = (string) ($raw ?? $default);
            }
        }

        return $values;
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = Cache::remember('app.settings', 300, function () {
            try {
                return self::query()->pluck('value', 'key')->toArray();
            } catch (\Throwable) {
                return [];
            }
        });

        return $settings[$key] ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value]
        );

        Cache::forget('app.settings');
    }
}
