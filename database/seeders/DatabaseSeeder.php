<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesPermissionsSeeder::class);

        $statuses = [
            ['status' => Status::PENDING, 'color' => 'coral'],
            ['status' => Status::CONFIRMED, 'color' => 'ocean'],
            ['status' => Status::CHECKED_IN, 'color' => 'ocean-light'],
            ['status' => Status::COMPLETED, 'color' => 'navy'],
            ['status' => Status::CANCELLED, 'color' => 'coral-dark'],
        ];

        foreach ($statuses as $item) {
            Status::updateOrCreate(['status' => $item['status']], ['color' => $item['color']]);
        }

        $defaultSettings = [
            'brand_name' => 'Blue Rent',
            'tagline' => 'Refined building & room stays designed for effortless comfort.',
            'currency_symbol' => '$',
            'tax_rate' => '0',
            'default_check_in_time' => '14:00',
            'default_check_out_time' => '12:00',
            'contact_email' => 'concierge@bluerent.test',
            'contact_phone' => '+1 (555) 234-8910',
        ];

        foreach ($defaultSettings as $key => $value) {
            Setting::setValue($key, $value);
        }

        $buildingsData = [
            [
                'name' => 'Sapphire Tower',
                'number' => 'BLD-101',
                'city' => 'Downtown District',
                'address' => '120 Harbor Boulevard',
                'floors_count' => 8,
                'latitude' => 25.1972000,
                'longitude' => 55.2744000,
                'description' => 'Waterfront flagship property offering panoramic coastal views, bespoke interior finishes, and direct harbor walk access.',
                'is_active' => true,
            ],
            [
                'name' => 'Azure Courtyard',
                'number' => 'BLD-102',
                'city' => 'Marina Promenade',
                'address' => '45 Coastal Way',
                'floors_count' => 5,
                'latitude' => 25.2048000,
                'longitude' => 55.2708000,
                'description' => 'Tranquil courtyard living nestled in the arts district, designed for extended stays and uninterrupted creative work.',
                'is_active' => true,
            ],
            [
                'name' => 'Cobalt Skyline Suites',
                'number' => 'BLD-103',
                'city' => 'Financial District',
                'address' => '88 Heights Avenue',
                'floors_count' => 12,
                'latitude' => 25.1895000,
                'longitude' => 55.2631000,
                'description' => 'Urban high-rise sanctuary featuring duplex layouts, private concierge key, and elevated skyline observation decks.',
                'is_active' => true,
            ],
        ];

        $buildings = [];
        foreach ($buildingsData as $b) {
            $buildings[$b['number']] = Building::updateOrCreate(['number' => $b['number']], $b);
        }

        $roomsData = [
            [
                'building_id' => $buildings['BLD-101']->id,
                'number' => 101,
                'name' => 'Sapphire Studio Loft',
                'floor' => 1,
                'people_number' => 2,
                'room_price' => 95.00,
                'size_sqm' => 34,
                'bed_type' => '1 Queen Bed',
                'description' => 'Sunlit studio with floor-to-ceiling windows, acoustic glazing, espresso bar, and dedicated desk.',
                'image' => 'images/home-page/dam-images-decor-2015-08-blue-bedrooms-blue-bedrooms-01.webp',
                'is_available' => true,
            ],
            [
                'building_id' => $buildings['BLD-101']->id,
                'number' => 204,
                'name' => 'Harbor Corner Suite',
                'floor' => 2,
                'people_number' => 4,
                'room_price' => 145.00,
                'size_sqm' => 58,
                'bed_type' => '1 King + Sofa Bed',
                'description' => 'The Harbor Corner Suite features panoramic marina views with floor-to-ceiling soundproof acoustic glass, ultra-plush King mattress, and spa-grade bath.',
                'image' => 'images/home-page/slider/OIP.jpeg',
                'is_available' => true,
            ],
            [
                'building_id' => $buildings['BLD-102']->id,
                'number' => 105,
                'name' => 'Courtyard Garden Room',
                'floor' => 1,
                'people_number' => 2,
                'room_price' => 82.00,
                'size_sqm' => 28,
                'bed_type' => '1 Queen Bed',
                'description' => 'Serene courtyard-facing room designed for calm sleep and effortless remote productivity.',
                'image' => 'images/home-page/slider/R.jpeg',
                'is_available' => true,
            ],
            [
                'building_id' => $buildings['BLD-102']->id,
                'number' => 302,
                'name' => 'Azure Deluxe Suite',
                'floor' => 3,
                'people_number' => 5,
                'room_price' => 180.00,
                'size_sqm' => 64,
                'bed_type' => '2 Queen Beds',
                'description' => 'Full two-bedroom courtyard apartment with dining nook, private veranda, and abundant daylight.',
                'image' => 'images/home-page/hero-section.jpg',
                'is_available' => true,
            ],
            [
                'building_id' => $buildings['BLD-103']->id,
                'number' => 801,
                'name' => 'Cobalt Executive Pod',
                'floor' => 8,
                'people_number' => 2,
                'room_price' => 125.00,
                'size_sqm' => 40,
                'bed_type' => '1 King Bed',
                'description' => 'High-floor minimalist suite with smart climate controls, blackout shades, and skyline desk.',
                'image' => 'images/home-page/dam-images-decor-2015-08-blue-bedrooms-blue-bedrooms-01.webp',
                'is_available' => true,
            ],
            [
                'building_id' => $buildings['BLD-103']->id,
                'number' => 1102,
                'name' => 'Executive Panoramic Suite',
                'floor' => 11,
                'people_number' => 6,
                'room_price' => 210.00,
                'size_sqm' => 110,
                'bed_type' => '2 King Beds + Lounge',
                'description' => 'Flagship penthouse suite with dual-facing corner balconies, separate living & dining lounge, and skyline views.',
                'image' => 'images/home-page/slider/OIP.jpeg',
                'is_available' => true,
            ],
        ];

        $rooms = [];
        foreach ($roomsData as $r) {
            $rooms[] = Room::updateOrCreate(
                ['building_id' => $r['building_id'], 'number' => $r['number']],
                $r
            );
        }

        if (Reservation::count() === 0) {
            $buyerUser = User::where('email', 'buyer@bluerent.test')->first();
            $confirmedStatus = Status::where('status', Status::CONFIRMED)->first();
            $pendingStatus = Status::where('status', Status::PENDING)->first();
            $checkedInStatus = Status::where('status', Status::CHECKED_IN)->first();
            $completedStatus = Status::where('status', Status::COMPLETED)->first();

            $samples = [
                [
                    'room' => $rooms[1],
                    'status' => $confirmedStatus,
                    'user_id' => $buyerUser?->id,
                    'guest_name' => $buyerUser?->name ?? 'Demo Buyer',
                    'guest_email' => $buyerUser?->email ?? 'buyer@bluerent.test',
                    'guest_phone' => $buyerUser?->phone ?? '+62 812-3456-7890',
                    'guests_count' => 2,
                    'check_in' => Carbon::today()->addDays(1),
                    'check_out' => Carbon::today()->addDays(4),
                    'notes' => 'Guest requested high-floor room and early luggage storage.',
                ],
                [
                    'room' => $rooms[0],
                    'status' => $checkedInStatus,
                    'user_id' => null,
                    'guest_name' => 'Marcus Vance',
                    'guest_email' => 'm.vance@solaris.io',
                    'guest_phone' => '+1 (555) 201-9988',
                    'guests_count' => 2,
                    'check_in' => Carbon::today(),
                    'check_out' => Carbon::today()->addDays(3),
                    'notes' => 'Checked in smoothly at reception.',
                ],
                [
                    'room' => $rooms[2],
                    'status' => $pendingStatus,
                    'user_id' => $buyerUser?->id,
                    'guest_name' => $buyerUser?->name ?? 'Demo Buyer',
                    'guest_email' => $buyerUser?->email ?? 'buyer@bluerent.test',
                    'guest_phone' => $buyerUser?->phone ?? '+62 812-3456-7890',
                    'guests_count' => 1,
                    'check_in' => Carbon::today()->addDays(3),
                    'check_out' => Carbon::today()->addDays(5),
                    'notes' => 'Awaiting confirmation.',
                ],
                [
                    'room' => $rooms[4],
                    'status' => $completedStatus,
                    'user_id' => null,
                    'guest_name' => 'Liam O\'Connor',
                    'guest_email' => 'liam.oc@example.com',
                    'guest_phone' => '+1 (555) 902-1144',
                    'guests_count' => 2,
                    'check_in' => Carbon::today()->subDays(5),
                    'check_out' => Carbon::today()->subDays(2),
                    'notes' => 'Past stay completed smoothly.',
                ],
            ];

            foreach ($samples as $sample) {
                $nights = max(1, $sample['check_in']->diffInDays($sample['check_out']));
                $baseAmount = round($nights * (float) $sample['room']->room_price, 2);

                Reservation::create([
                    'room_id' => $sample['room']->id,
                    'status_id' => $sample['status']->id,
                    'user_id' => $sample['user_id'],
                    'guest_name' => $sample['guest_name'],
                    'guest_email' => $sample['guest_email'],
                    'guest_phone' => $sample['guest_phone'],
                    'guests_count' => $sample['guests_count'],
                    'check_in_date' => $sample['check_in']->toDateString(),
                    'check_out_date' => $sample['check_out']->toDateString(),
                    'check_in_time' => '14:00',
                    'nights' => $nights,
                    'base_amount' => $baseAmount,
                    'price' => $baseAmount,
                    'notes' => $sample['notes'],
                ]);
            }
        }
    }
}
