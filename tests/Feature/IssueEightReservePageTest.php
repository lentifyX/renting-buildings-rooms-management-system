<?php

namespace Tests\Feature;

use App\Livewire\ReservePage;
use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Status;
use App\Models\User;
use App\Services\ReservationBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class IssueEightReservePageTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        foreach ([Status::PENDING, Status::CONFIRMED, Status::CANCELLED] as $status) {
            Status::create(['status' => $status, 'color' => 'ocean']);
        }

        $building = Building::create([
            'name' => 'Checkout Building',
            'number' => 'CHECKOUT-1',
            'floors_count' => 3,
            'is_active' => true,
        ]);
        $this->room = Room::create([
            'building_id' => $building->id,
            'number' => 101,
            'name' => 'Checkout Suite',
            'floor' => 1,
            'people_number' => 3,
            'room_price' => 100,
            'is_available' => true,
        ]);
        Setting::setValue('tax_rate', '10');
    }

    public function test_reserve_route_shows_bookable_room_and_updates_price_from_selected_dates(): void
    {
        $checkIn = Carbon::tomorrow()->toDateString();
        $checkOut = Carbon::tomorrow()->addDays(2)->toDateString();

        $this->get(route('reserve', [
            'room' => $this->room->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
        ]))
            ->assertOk()
            ->assertSee('Checkout Suite')
            ->assertSee('$220.00');
    }

    public function test_logged_in_buyer_contact_details_are_prefilled(): void
    {
        $buyer = User::create([
            'name' => 'Checkout Buyer',
            'email' => 'checkout@example.test',
            'phone' => '+1 555 0100',
            'password' => 'password',
        ]);

        Livewire::actingAs($buyer)
            ->test(ReservePage::class)
            ->assertSet('guest_name', 'Checkout Buyer')
            ->assertSet('guest_email', 'checkout@example.test')
            ->assertSet('guest_phone', '+1 555 0100');
    }

    public function test_successful_checkout_creates_reservation_with_buyer_and_shows_receipt(): void
    {
        $buyer = User::create([
            'name' => 'Checkout Buyer',
            'email' => 'checkout@example.test',
            'phone' => '+1 555 0100',
            'password' => 'password',
        ]);

        Livewire::actingAs($buyer)
            ->test(ReservePage::class)
            ->set('room_id', (string) $this->room->id)
            ->set('check_in_date', Carbon::tomorrow()->toDateString())
            ->set('check_out_date', Carbon::tomorrow()->addDays(2)->toDateString())
            ->set('check_in_time', '14:00')
            ->set('guests_count', 2)
            ->set('guest_name', $buyer->name)
            ->set('guest_email', $buyer->email)
            ->set('guest_phone', $buyer->phone)
            ->call('submitReservation')
            ->assertHasNoErrors()
            ->assertSee('Reservation Submitted')
            ->assertSee('Booking');

        $reservation = Reservation::query()->firstOrFail();
        $this->assertSame($buyer->id, $reservation->user_id);
        $this->assertSame(2, $reservation->nights);
        $this->assertSame('220.00', $reservation->price);
        $this->assertMatchesRegularExpression('/^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{5}$/', $reservation->booking_code);
    }

    public function test_guest_can_complete_checkout_without_an_account(): void
    {
        Livewire::test(ReservePage::class)
            ->set('room_id', (string) $this->room->id)
            ->set('check_in_date', Carbon::tomorrow()->toDateString())
            ->set('check_out_date', Carbon::tomorrow()->addDay()->toDateString())
            ->set('check_in_time', '14:00')
            ->set('guests_count', 1)
            ->set('guest_name', 'Guest Buyer')
            ->set('guest_email', 'guest@example.test')
            ->call('submitReservation')
            ->assertHasNoErrors()
            ->assertSee('Reservation Submitted');

        $this->assertDatabaseHas('reservations', [
            'guest_email' => 'guest@example.test',
            'user_id' => null,
        ]);
    }

    public function test_unavailable_room_cannot_be_opened_or_submitted_directly(): void
    {
        $this->room->update(['is_available' => false]);

        $this->get(route('reserve', ['room' => $this->room->id]))->assertNotFound();

        Livewire::test(ReservePage::class)
            ->set('room_id', (string) $this->room->id)
            ->set('check_in_date', Carbon::tomorrow()->toDateString())
            ->set('check_out_date', Carbon::tomorrow()->addDay()->toDateString())
            ->set('check_in_time', '14:00')
            ->set('guests_count', 1)
            ->set('guest_name', 'Guest Buyer')
            ->set('guest_email', 'guest@example.test')
            ->call('submitReservation')
            ->assertHasErrors('room_id');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_checkout_validates_guest_capacity_and_date_conflicts(): void
    {
        $checkIn = Carbon::tomorrow()->toDateString();
        $checkOut = Carbon::tomorrow()->addDays(2)->toDateString();
        $statusId = Status::query()->where('status', Status::PENDING)->value('id');

        app(ReservationBookingService::class)->createReservation([
            'room_id' => $this->room->id,
            'status_id' => $statusId,
            'guest_name' => 'Existing Guest',
            'guest_email' => 'existing@example.test',
            'guests_count' => 1,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
        ]);

        Livewire::test(ReservePage::class)
            ->set('room_id', (string) $this->room->id)
            ->set('check_in_date', $checkIn)
            ->set('check_out_date', $checkOut)
            ->set('check_in_time', '14:00')
            ->set('guests_count', 4)
            ->set('guest_name', 'New Guest')
            ->set('guest_email', 'new@example.test')
            ->call('submitReservation')
            ->assertHasErrors('guests_count');

        Livewire::test(ReservePage::class)
            ->set('room_id', (string) $this->room->id)
            ->set('check_in_date', $checkIn)
            ->set('check_out_date', $checkOut)
            ->set('check_in_time', '14:00')
            ->set('guests_count', 1)
            ->set('guest_name', 'New Guest')
            ->set('guest_email', 'new@example.test')
            ->call('submitReservation')
            ->assertHasErrors('check_in_date');
    }
}
