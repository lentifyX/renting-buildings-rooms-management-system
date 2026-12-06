<?php

namespace Tests\Feature;

use App\Livewire\ShowRooms;
use App\Models\Building;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Status;
use App\Models\User;
use App\Services\ReservationBookingService;
use App\Services\ReservationPricingService;
use App\Services\RoomAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

class IssueSevenReservationBookingTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private User $buyer;

    private ReservationBookingService $booking;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            Status::PENDING,
            Status::CONFIRMED,
            Status::CHECKED_IN,
            Status::COMPLETED,
            Status::CANCELLED,
        ] as $status) {
            Status::create(['status' => $status, 'color' => 'ocean']);
        }

        $building = Building::create([
            'name' => 'Test Building',
            'number' => 'TEST-1',
            'floors_count' => 3,
            'is_active' => true,
        ]);
        $this->room = Room::create([
            'building_id' => $building->id,
            'number' => 101,
            'name' => 'Test Suite',
            'floor' => 1,
            'people_number' => 3,
            'room_price' => 100,
            'is_available' => true,
        ]);
        $this->buyer = User::create([
            'name' => 'Test Buyer',
            'email' => 'buyer@example.test',
            'password' => 'password',
        ]);
        Setting::setValue('tax_rate', '10');

        $this->booking = app(ReservationBookingService::class);
    }

    public function test_pricing_uses_room_price_nights_and_configured_tax(): void
    {
        $amounts = app(ReservationPricingService::class)->calculate(
            $this->room,
            '2026-12-10',
            '2026-12-12'
        );

        $this->assertSame([
            'nights' => 2,
            'base_amount' => 200.0,
            'price' => 220.0,
        ], $amounts);
    }

    public function test_booking_creation_is_atomic_calculates_total_and_attaches_buyer(): void
    {
        $reservation = $this->booking->createReservation($this->attributes(), $this->buyer);

        $this->assertSame($this->buyer->id, $reservation->user_id);
        $this->assertSame(2, $reservation->nights);
        $this->assertSame('200.00', $reservation->base_amount);
        $this->assertSame('220.00', $reservation->price);
        $this->assertMatchesRegularExpression('/^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{5}$/', $reservation->booking_code);
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id]);
    }

    public function test_overlapping_dates_are_rejected_but_checkout_day_turnover_is_allowed(): void
    {
        $this->booking->createReservation($this->attributes([
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
        ]));

        $this->expectException(ValidationException::class);
        $this->booking->createReservation($this->attributes([
            'check_in_date' => '2026-12-11',
            'check_out_date' => '2026-12-13',
        ]));
    }

    public function test_checkout_day_can_be_the_next_reservations_check_in_day(): void
    {
        $this->booking->createReservation($this->attributes([
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
        ]));

        $nextReservation = $this->booking->createReservation($this->attributes([
            'check_in_date' => '2026-12-12',
            'check_out_date' => '2026-12-14',
        ]));

        $this->assertDatabaseHas('reservations', ['id' => $nextReservation->id]);
    }

    public function test_cancelled_reservations_do_not_block_availability(): void
    {
        $cancelled = Status::where('status', Status::CANCELLED)->firstOrFail();
        $this->booking->createReservation($this->attributes([
            'status_id' => $cancelled->id,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
        ]));

        $this->assertTrue(app(RoomAvailabilityService::class)->isAvailable(
            $this->room->id,
            '2026-12-11',
            '2026-12-13'
        ));
    }

    public function test_booking_rejects_excess_guests_and_unbookable_rooms(): void
    {
        try {
            $this->booking->createReservation($this->attributes(['guests_count' => 4]));
            $this->fail('The room capacity should be enforced.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('guests_count', $exception->errors());
        }

        $this->room->update(['is_available' => false]);

        try {
            $this->booking->createReservation($this->attributes());
            $this->fail('An unavailable room should not be bookable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('room_id', $exception->errors());
        }
    }

    public function test_update_recalculates_price_and_excludes_the_current_reservation_from_overlap_check(): void
    {
        $reservation = $this->booking->createReservation($this->attributes());
        $updated = $this->booking->updateReservation($reservation, $this->attributes([
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-13',
        ]));

        $this->assertSame(3, $updated->nights);
        $this->assertSame('300.00', $updated->base_amount);
        $this->assertSame('330.00', $updated->price);
    }

    public function test_buyer_cancellation_is_owner_and_pending_only(): void
    {
        $pending = $this->booking->createReservation($this->attributes(), $this->buyer);
        $otherBuyer = User::create([
            'name' => 'Other Buyer',
            'email' => 'other@example.test',
            'password' => 'password',
        ]);

        try {
            $this->booking->cancelByBuyer($pending, $otherBuyer);
            $this->fail('A different buyer must not cancel this reservation.');
        } catch (AccessDeniedHttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $cancelled = $this->booking->cancelByBuyer($pending, $this->buyer);
        $this->assertSame(Status::CANCELLED, $cancelled->status->status);

        $confirmed = $this->booking->createReservation($this->attributes([
            'status_id' => Status::where('status', Status::CONFIRMED)->value('id'),
            'check_in_date' => '2026-12-15',
            'check_out_date' => '2026-12-17',
        ]), $this->buyer);

        try {
            $this->booking->cancelByBuyer($confirmed, $this->buyer);
            $this->fail('A non-pending reservation must not be cancelled by the buyer.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }
    }

    public function test_public_room_availability_uses_the_migrated_date_columns(): void
    {
        $this->withoutVite();

        $this->booking->createReservation($this->attributes([
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
        ]));

        $this->get('/rooms?check_in=2026-12-11&check_out=2026-12-13')->assertOk();
        $this->getJson('/api/rooms?check_in=2026-12-11&check_out=2026-12-13')
            ->assertOk()
            ->assertJsonPath('data.0.is_available_for_dates', false);

        $this->getJson('/api/rooms?search=tEsT%20sUiTe')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Test Suite');

        Livewire::test(ShowRooms::class)
            ->set('search', 'tEsT sUiTe')
            ->assertSee('Test Suite');
    }

    private function attributes(array $overrides = []): array
    {
        return array_merge([
            'room_id' => $this->room->id,
            'status_id' => Status::where('status', Status::PENDING)->value('id'),
            'guest_name' => 'Test Guest',
            'guest_email' => 'guest@example.test',
            'guest_phone' => '+1 555 0100',
            'guests_count' => 2,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
            'check_in_time' => '14:00',
            'notes' => null,
        ], $overrides);
    }
}
