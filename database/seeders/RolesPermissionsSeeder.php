<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guard = 'web';

        $modules = [
            'dashboard',
            'buildings',
            'rooms',
            'reservations',
            'users',
            'roles',
            'permissions',
            'settings',
        ];

        $actions = ['view', 'create', 'update', 'delete'];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                Permission::findOrCreate("{$module}-{$action}", $guard);
            }
        }

        $adminRole = Role::findOrCreate('admin', $guard);
        $adminRole->syncPermissions(Permission::where('guard_name', $guard)->get());

        Role::findOrCreate('buyer', $guard);

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@bluerent.test'],
            [
                'name' => 'Admin Blue Rent',
                'phone' => '+62 811-0000-0001',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $adminUser->syncRoles(['admin']);

        $buyerUser = User::firstOrCreate(
            ['email' => 'buyer@bluerent.test'],
            [
                'name' => 'Demo Buyer',
                'phone' => '+62 812-3456-7890',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $buyerUser->syncRoles(['buyer']);
    }
}
