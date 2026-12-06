<?php

namespace Tests\Feature;

use App\Livewire\BookingLookup;
use App\Livewire\Buyer\MyBookings;
use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Status;
use App\Models\User;
use App\Services\ReservationBookingService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IssueNineBuyerBookingsTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $otherBuyer;

    private User $admin;

    private array $statusIds;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesPermissionsSeeder::class);

        $this->statusIds = [];
        foreach ([
            Status::PENDING,
            Status::CONFIRMED,
            Status::CHECKED_IN,
            Status::COMPLETED,
            Status::CANCELLED,
        ] as $status) {
            $this->statusIds[$status] = Status::create([
                'status' => $status,
                'color' => 'ocean',
            ])->id;
        }

        $this->buyer = $this->createUser('buyer', 'buyer-one@example.test');
        $this->otherBuyer = $this->createUser('buyer', 'buyer-two@example.test');
        $this->admin = $this->createUser('admin', 'admin@example.test');
    }

    public function test_my_bookings_requires_a_buyer_and_lists_only_the_current_buyers_reservations(): void
    {
        $pending = $this->createReservation($this->buyer, 'A1B2C', Status::PENDING);
        $confirmed = $this->createReservation($this->buyer, 'D3E4F', Status::CONFIRMED);
        $other = $this->createReservation($this->otherBuyer, 'G5H6J', Status::PENDING);

        $this->get('/my-bookings')->assertRedirect('/login');
        $this->actingAs($this->admin)->get('/my-bookings')->assertForbidden();

        Livewire::actingAs($this->buyer)
            ->test(MyBookings::class)
            ->assertSee($this->buyer->name)
            ->assertSee($pending->booking_code)
            ->assertSee($confirmed->booking_code)
            ->assertDontSee($other->booking_code);
    }

    public function test_homepage_loads_live_building_room_counts_and_catalog_links(): void
    {
        $reservation = $this->createReservation($this->buyer, 'A1B2C', Status::PENDING);
        $buildingId = $reservation->room->building_id;

        $this->get('/')
            ->assertOk()
            ->assertSeeText('1')
            ->assertSee('Active Buildings')
            ->assertSee('Ready Suites')
            ->assertSee('$100')
            ->assertSee('Building 1')
            ->assertSee('/rooms?building_id='.$buildingId, false)
            ->assertSee('Suite 1');
    }

    public function test_buyer_can_filter_bookings_by_status_and_cancel_only_pending_ones(): void
    {
        $pending = $this->createReservation($this->buyer, 'A1B2C', Status::PENDING);
        $confirmed = $this->createReservation($this->buyer, 'D3E4F', Status::CONFIRMED);

        Livewire::actingAs($this->buyer)
            ->test(MyBookings::class)
            ->set('statusFilter', (string) $this->statusIds[Status::CONFIRMED])
            ->assertSee($confirmed->booking_code)
            ->assertDontSee($pending->booking_code)
            ->set('statusFilter', '')
            ->call('cancelReservation', $pending->id)
            ->assertSee('has been cancelled')
            ->assertDontSee('Cancel Booking');

        $this->assertSame(
            Status::CANCELLED,
            $pending->fresh()->status->status
        );
        $this->assertSame(Status::CONFIRMED, $confirmed->fresh()->status->status);

        Livewire::actingAs($this->buyer)
            ->test(MyBookings::class)
            ->call('cancelReservation', $confirmed->id)
            ->assertHasErrors();
        $this->assertSame(Status::CONFIRMED, $confirmed->fresh()->status->status);
    }

    public function test_livewire_cannot_cancel_another_buyers_reservation_even_if_action_is_forged(): void
    {
        $otherReservation = $this->createReservation($this->otherBuyer, 'G5H6J', Status::PENDING);

        try {
            Livewire::actingAs($this->buyer)
                ->test(MyBookings::class)
                ->call('cancelReservation', $otherReservation->id);
            $this->fail('A buyer must not operate on another buyer reservation.');
        } catch (ModelNotFoundException) {
            $this->assertSame(Status::PENDING, $otherReservation->fresh()->status->status);
        }

        $this->assertSame(Status::PENDING, $otherReservation->fresh()->status->status);
    }

    public function test_buyer_api_requires_authentication_and_returns_only_owned_reservations(): void
    {
        $owned = $this->createReservation($this->buyer, 'A1B2C', Status::PENDING);
        $other = $this->createReservation($this->otherBuyer, 'G5H6J', Status::PENDING);

        $this->getJson('/api/buyer/reservations')->assertUnauthorized();
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/buyer/reservations')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);

        $this->actingAs($this->buyer, 'sanctum')
            ->getJson('/api/buyer/reservations')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.reservations.0.booking_code', $owned->booking_code)
            ->assertJsonMissing(['booking_code' => $other->booking_code]);

        $this->getJson('/api/buyer/reservations?status_id='.$this->statusIds[Status::CANCELLED])
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);
    }

    public function test_buyer_api_details_enforce_ownership_and_include_full_owned_booking_details(): void
    {
        $owned = $this->createReservation($this->buyer, 'A1B2C', Status::PENDING);
        $other = $this->createReservation($this->otherBuyer, 'G5H6J', Status::PENDING);

        $this->actingAs($this->buyer, 'sanctum')
            ->getJson('/api/buyer/reservations/'.$owned->booking_code)
            ->assertOk()
            ->assertJsonPath('data.booking_code', $owned->booking_code)
            ->assertJsonPath('data.guest_email', $this->buyer->email)
            ->assertJsonPath('data.room.building_name', 'Building 1');

        $this->getJson('/api/buyer/reservations/'.$other->booking_code)->assertForbidden();
        $this->getJson('/api/buyer/reservations/NOT-VALID')->assertUnprocessable();
        $this->getJson('/api/buyer/reservations/Z9Z9Z')->assertNotFound();
    }

    public function test_buyer_api_cancellation_checks_owner_and_pending_status_server_side(): void
    {
        $ownedPending = $this->createReservation($this->buyer, 'A1B2C', Status::PENDING);
        $otherPending = $this->createReservation($this->otherBuyer, 'G5H6J', Status::PENDING);
        $ownedConfirmed = $this->createReservation($this->buyer, 'D3E4F', Status::CONFIRMED);

        $this->patchJson('/api/buyer/reservations/'.$ownedPending->booking_code.'/cancel')
            ->assertUnauthorized();

        $this->actingAs($this->buyer, 'sanctum')
            ->patchJson('/api/buyer/reservations/'.$ownedPending->booking_code.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status.status', Status::CANCELLED);

        $this->patchJson('/api/buyer/reservations/'.$otherPending->booking_code.'/cancel')
            ->assertForbidden();
        $this->patchJson('/api/buyer/reservations/'.$ownedConfirmed->booking_code.'/cancel')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->patchJson('/api/buyer/reservations/Z9Z9Z/cancel')->assertNotFound();

        $this->assertSame(Status::PENDING, $otherPending->fresh()->status->status);
        $this->assertSame(Status::CONFIRMED, $ownedConfirmed->fresh()->status->status);
    }

    public function test_booking_receipt_link_prefills_lookup_page_with_booking_code(): void
    {
        $reservation = $this->createReservation($this->buyer, 'A1B2C', Status::PENDING);

        Livewire::actingAs($this->buyer)
            ->test(MyBookings::class)
            ->assertSee(route('booking.lookup', ['code' => $reservation->booking_code]));

        $this->get('/booking?code='.$reservation->booking_code)
            ->assertOk()
            ->assertSee($reservation->booking_code)
            ->assertSee($reservation->guest_name)
            ->assertSee('Reservation Found');

        Livewire::test(BookingLookup::class)
            ->assertSet('bookingCode', '')
            ->assertDontSee('Reservation Found');
    }

    private function createUser(string $role, string $email): User
    {
        $user = User::create([
            'name' => ucfirst($role).' '.strstr($email, '@', true),
            'email' => $email,
            'phone' => '+1 555 0100',
            'password' => 'password',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createReservation(User $owner, string $bookingCode, string $status): Reservation
    {
        $number = (int) Room::query()->count() + 1;
        $building = Building::create([
            'name' => "Building {$number}",
            'number' => "BLD-{$number}",
            'floors_count' => 3,
            'is_active' => true,
        ]);
        $room = Room::create([
            'building_id' => $building->id,
            'number' => $number,
            'name' => "Suite {$number}",
            'floor' => 1,
            'people_number' => 3,
            'room_price' => 100,
            'is_available' => true,
        ]);
        $reservation = app(ReservationBookingService::class)->createReservation([
            'room_id' => $room->id,
            'status_id' => $this->statusIds[$status],
            'guest_name' => $owner->name,
            'guest_email' => $owner->email,
            'guest_phone' => $owner->phone,
            'guests_count' => 2,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
            'check_in_time' => '14:00',
            'notes' => 'Quiet room requested.',
        ], $owner);
        $reservation->update(['booking_code' => $bookingCode]);

        return $reservation->fresh(['room.building', 'status']);
    }
}
