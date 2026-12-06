<?php

use App\Http\Controllers\Auth\AuthController;
use App\Livewire\Admin\BuildingsManager;
use App\Livewire\Admin\ReservationsManager;
use App\Livewire\Admin\RoomsManager;
use App\Livewire\Admin\SettingsManager;
use App\Livewire\Admin\UsersManager;
use App\Livewire\BookingLookup;
use App\Livewire\ReservePage;
use App\Livewire\ShowRooms;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('index');
})->name('home');

Route::get('/rooms', ShowRooms::class)->name('rooms');

Route::get('/reserve', ReservePage::class)->name('reserve');

Route::get('/booking', BookingLookup::class)->name('booking.lookup');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::get('/admin/login', function () {
    return redirect()->route('login');
})->name('admin.login');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/my-bookings', function () {
    return response(Blade::render(
        '@component(\'layouts.guest\', [\'title\' => \'Riwayat Booking - Blue Rent\'])<section class="max-w-2xl mx-auto py-12"><div class="rounded-card bg-surface-container-lowest/90 border border-offwhite-dark p-space-lg glass-card-shadow text-center"><h1 class="font-headline-lg text-headline-md text-navy-base">Riwayat Booking Saya</h1><p class="mt-space-sm text-body-md text-navy-light">Akun Anda telah masuk. Halaman daftar reservasi akan tampil di sini.</p></div></section>@endcomponent'
    ));
})->middleware('auth')->name('my-bookings');

Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', function () {
        return redirect()->to('/admin/buildings');
    });
    Route::get('/reservations', ReservationsManager::class)->name('admin.reservations');
    Route::get('/buildings', BuildingsManager::class)->name('admin.buildings');
    Route::get('/rooms', RoomsManager::class)->name('admin.rooms');
    Route::get('/users', UsersManager::class)->name('admin.users');
    Route::get('/settings', SettingsManager::class)->name('admin.settings');
});

// Ensure /admin/statuses is not accessible (Issue #4 AC)
Route::get('/admin/statuses', function () {
    abort(404);
})->middleware(['auth', 'admin']);
