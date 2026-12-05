<?php

namespace Tests\Feature;

use App\Livewire\Admin\SettingsManager;
use App\Livewire\Admin\UsersManager;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class IssueThreeUsersAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermissionsSeeder::class);

        $this->admin = User::where('email', 'admin@bluerent.test')->firstOrFail();
        $this->buyer = User::where('email', 'buyer@bluerent.test')->firstOrFail();
    }

    public function test_admin_users_page_and_livewire_crud_preserve_password_and_prevent_self_delete(): void
    {
        $this->actingAs($this->buyer)->get('/admin/users')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/users')->assertOk();

        Livewire::actingAs($this->admin)
            ->test(UsersManager::class)
            ->set('name', 'Aoi Nakamura')
            ->set('email', 'aoi@example.com')
            ->set('phone', '+62 812-1111-2222')
            ->set('role', 'buyer')
            ->set('password', 'secret1234')
            ->call('save')
            ->assertHasNoErrors();

        $created = User::where('email', 'aoi@example.com')->firstOrFail();
        $this->assertTrue($created->hasRole('buyer'));
        $this->assertTrue(Hash::check('secret1234', $created->password));

        Livewire::actingAs($this->admin)
            ->test(UsersManager::class)
            ->call('edit', $created->id)
            ->set('name', 'Aoi Updated')
            ->set('role', 'admin')
            ->set('password', '')
            ->call('save')
            ->assertHasNoErrors();

        $created->refresh();
        $this->assertSame('Aoi Updated', $created->name);
        $this->assertTrue($created->hasRole('admin'));
        $this->assertTrue(Hash::check('secret1234', $created->password));

        Livewire::actingAs($this->admin)
            ->test(UsersManager::class)
            ->call('deleteUser', $this->admin->id)
            ->assertHasErrors(['delete']);

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

        Livewire::actingAs($this->admin)
            ->test(UsersManager::class)
            ->call('deleteUser', $created->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_admin_settings_livewire_saves_configuration_and_clears_cache(): void
    {
        $this->actingAs($this->buyer)->get('/admin/settings')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/settings')->assertOk();

        Setting::setValue('brand_name', 'Blue Rent');
        $this->assertSame('Blue Rent', Setting::getValue('brand_name'));
        $this->assertTrue(Cache::has('app.settings'));

        Livewire::actingAs($this->admin)
            ->test(SettingsManager::class)
            ->set('brand_name', 'Azure Horizon')
            ->set('tagline', 'Luxury residences crafted for modern stays.')
            ->set('currency_symbol', 'Rp')
            ->set('tax_rate', '11')
            ->set('default_check_in_time', '15:00')
            ->set('default_check_out_time', '11:00')
            ->set('contact_email', 'hello@azurehorizon.test')
            ->set('contact_phone', '+62 21-555-0199')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('settings', ['key' => 'brand_name', 'value' => 'Azure Horizon']);
        $this->assertDatabaseHas('settings', ['key' => 'tax_rate', 'value' => '11']);

        $this->getJson('/api/settings/public')
            ->assertOk()
            ->assertJsonPath('data.brand_name', 'Azure Horizon')
            ->assertJsonPath('data.currency_symbol', 'Rp')
            ->assertJsonPath('data.tax_rate', 11)
            ->assertJsonPath('data.default_check_in_time', '15:00');
    }

    public function test_admin_users_rest_api_crud_and_self_delete_guard(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
        $this->actingAs($this->buyer, 'sanctum')->getJson('/api/admin/users')->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users?role=buyer')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'buyer@bluerent.test');

        $storeRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/users', [
                'name' => 'New Buyer',
                'email' => 'newbuyer@example.com',
                'phone' => '+62 819-0000-1111',
                'role' => 'buyer',
                'password' => 'password123',
            ]);

        $storeRes->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'buyer');

        $userId = $storeRes->json('data.id');
        $created = User::findOrFail($userId);
        $this->assertTrue(Hash::check('password123', $created->password));

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/users/{$userId}", [
                'name' => 'Promoted Admin',
                'email' => 'newbuyer@example.com',
                'role' => 'admin',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Promoted Admin')
            ->assertJsonPath('data.role', 'admin');

        $created->refresh();
        $this->assertTrue(Hash::check('password123', $created->password));

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/users/{$this->admin->id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/users/{$userId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_settings_rest_api_public_and_admin_endpoints(): void
    {
        $this->getJson('/api/admin/settings')->assertUnauthorized();
        $this->actingAs($this->buyer, 'sanctum')->getJson('/api/admin/settings')->assertForbidden();

        $this->getJson('/api/settings/public')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'brand_name',
                    'tagline',
                    'currency_symbol',
                    'tax_rate',
                    'default_check_in_time',
                    'default_check_out_time',
                    'contact_email',
                    'contact_phone',
                ],
            ]);

        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/admin/settings', [
                'brand_name' => 'Blue Rent Elite',
                'tagline' => 'Curated executive suites.',
                'currency_symbol' => '$',
                'tax_rate' => 5,
                'default_check_in_time' => '14:00',
                'default_check_out_time' => '12:00',
                'contact_email' => 'concierge@bluerent.test',
                'contact_phone' => '+1 (555) 234-8910',
            ])
            ->assertOk()
            ->assertJsonPath('data.brand_name', 'Blue Rent Elite')
            ->assertJsonPath('data.tax_rate', 5);

        $this->getJson('/api/settings/public')
            ->assertOk()
            ->assertJsonPath('data.brand_name', 'Blue Rent Elite')
            ->assertJsonPath('data.tax_rate', 5);
    }
}
