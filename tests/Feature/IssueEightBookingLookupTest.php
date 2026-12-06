<?php

namespace Tests\Feature;

use App\Livewire\BookingLookup;
use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Status;
use App\Services\ReservationBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IssueEightBookingLookupTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        foreach ([Status::PENDING, Status::CONFIRMED] as $status) {
            Status::create(['status' => $status, 'color' => 'ocean']);
        }
        Setting::setValue('tax_rate', '10');

        $building = Building::create([
            'name' => 'Lookup Building',
            'number' => 'LOOKUP-1',
            'floors_count' => 3,
            'is_active' => true,
        ]);
        $this->room = Room::create([
            'building_id' => $building->id,
            'number' => 204,
            'name' => 'Lookup Suite',
            'floor' => 2,
            'people_number' => 3,
            'room_price' => 145,
            'is_available' => true,
        ]);

        $this->reservation = app(ReservationBookingService::class)->createReservation([
            'room_id' => $this->room->id,
            'guest_name' => 'Lookup Guest',
            'guest_email' => 'lookup@example.test',
            'guests_count' => 2,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-13',
            'check_in_time' => '14:00',
        ]);
        $this->reservation->update(['booking_code' => 'A7K9M']);
    }

    public function test_booking_lookup_page_uses_only_a_five_character_code_input(): void
    {
        $this->get(route('booking.lookup'))
            ->assertOk()
            ->assertSee('Check Reservation Status')
            ->assertSee('maxlength="5"', false)
            ->assertSee('size="5"', false)
            ->assertDontSee('type="email"', false)
            ->assertDontSee('name="email"', false);
    }

    public function test_lookup_page_finds_booking_case_insensitively_and_displays_reservation_details(): void
    {
        Livewire::test(BookingLookup::class)
            ->set('bookingCode', 'a7k9m')
            ->call('lookupReservation')
            ->assertHasNoErrors()
            ->assertSet('bookingCode', 'A7K9M')
            ->assertSet('reservationId', $this->reservation->id)
            ->assertSee('Lookup Guest')
            ->assertSee('Lookup Suite')
            ->assertSee('Lookup Building')
            ->assertSee('Pending')
            ->assertSee('Dec 10, 2026')
            ->assertSee('$478.50');
    }

    public function test_lookup_page_validates_code_shape_and_shows_not_found_result(): void
    {
        Livewire::test(BookingLookup::class)
            ->set('bookingCode', 'A-7')
            ->call('lookupReservation')
            ->assertHasErrors('bookingCode');

        Livewire::test(BookingLookup::class)
            ->set('bookingCode', 'Z9Z9Z')
            ->call('lookupReservation')
            ->assertHasNoErrors()
            ->assertSee('No matching reservation found')
            ->assertSee('Z9Z9Z');
    }

    public function test_public_api_returns_reservation_for_lowercase_code(): void
    {
        $this->getJson('/api/reservations/lookup/a7k9m')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.booking_code', 'A7K9M')
            ->assertJsonPath('data.status.status', Status::PENDING)
            ->assertJsonPath('data.room.name', 'Lookup Suite')
            ->assertJsonPath('data.room.building_name', 'Lookup Building')
            ->assertJsonPath('data.guest_name', 'Lookup Guest')
            ->assertJsonPath('data.check_in_date', '2026-12-10')
            ->assertJsonPath('data.check_out_date', '2026-12-13')
            ->assertJsonPath('data.nights', 3)
            ->assertJsonPath('data.price', 478.5)
            ->assertJsonMissingPath('data.guest_email');
    }

    public function test_public_api_rejects_invalid_codes_and_returns_404_for_unknown_codes(): void
    {
        $this->getJson('/api/reservations/lookup/A-7')
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('booking_code');

        $this->getJson('/api/reservations/lookup/Z9Z9Z')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null);
    }
}
