<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Policies\BuildingPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\ReservationPolicy;
use App\Policies\RolePolicy;
use App\Policies\RoomPolicy;
use App\Policies\UserPolicy;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IssueTwoAuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermissionsSeeder::class);
    }

    public function test_guest_can_view_unified_login_without_demo_hints_and_admin_login_redirects(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertDontSee('admin@bluerent.test');
        $response->assertDontSee('buyer@bluerent.test');
        $response->assertDontSeeText('buyer');

        $this->get('/admin/login')->assertRedirect('/login');
    }

    public function test_guest_can_register_via_web_with_phone_and_receives_buyer_role(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertDontSeeText('buyer');

        $response = $this->post('/register', [
            'name' => 'Sora Takahashi',
            'email' => 'sora@example.com',
            'phone' => '+62 812-3456-7890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/my-bookings');

        $user = User::where('email', 'sora@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('+62 812-3456-7890', $user->phone);
        $this->assertTrue($user->hasRole('buyer'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_buyer_login_redirects_to_my_bookings_and_blocks_admin_access(): void
    {
        $buyer = User::where('email', 'buyer@bluerent.test')->firstOrFail();

        $this->get('/admin')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => 'buyer@bluerent.test',
            'password' => 'password',
        ]);

        $response->assertRedirect('/my-bookings');
        $this->assertAuthenticatedAs($buyer);

        $this->get('/my-bookings')->assertOk();
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/buildings')->assertForbidden();
    }

    public function test_admin_login_via_same_page_redirects_to_admin(): void
    {
        $admin = User::where('email', 'admin@bluerent.test')->firstOrFail();

        $response = $this->post('/login', [
            'email' => 'admin@bluerent.test',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_sanctum_auth_api_endpoints_and_protected_access(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/admin/buildings')->assertUnauthorized();

        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'Kenji Sato',
            'email' => 'kenji@example.com',
            'phone' => '+62 813-9999-8888',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'kenji@example.com')
            ->assertJsonPath('data.user.phone', '+62 813-9999-8888')
            ->assertJsonPath('data.user.role', 'buyer');

        $this->postJson('/api/auth/login', [
            'email' => 'kenji@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'kenji@example.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'buyer');

        $token = $loginResponse->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'kenji@example.com')
            ->assertJsonPath('data.role', 'buyer');

        $this->withToken($token)
            ->getJson('/api/admin/buildings')
            ->assertForbidden();

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_model_policies_are_registered_and_enforce_permissions(): void
    {
        $this->assertInstanceOf(BuildingPolicy::class, Gate::getPolicyFor(Building::class));
        $this->assertInstanceOf(RoomPolicy::class, Gate::getPolicyFor(Room::class));
        $this->assertInstanceOf(ReservationPolicy::class, Gate::getPolicyFor(Reservation::class));
        $this->assertInstanceOf(UserPolicy::class, Gate::getPolicyFor(User::class));
        $this->assertInstanceOf(RolePolicy::class, Gate::getPolicyFor(Role::class));
        $this->assertInstanceOf(PermissionPolicy::class, Gate::getPolicyFor(Permission::class));

        $admin = User::where('email', 'admin@bluerent.test')->firstOrFail();
        $buyer = User::where('email', 'buyer@bluerent.test')->firstOrFail();

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', Building::class));
        $this->assertTrue(Gate::forUser($admin)->allows('create', Reservation::class));
        $this->assertFalse(Gate::forUser($buyer)->allows('viewAny', Building::class));
        $this->assertFalse(Gate::forUser($buyer)->allows('viewAny', User::class));
    }
}
