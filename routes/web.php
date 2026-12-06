<?php

use App\Http\Controllers\Auth\AuthController;
use App\Livewire\Admin\BuildingsManager;
use App\Livewire\Admin\ReservationsManager;
use App\Livewire\Admin\RoomsManager;
use App\Livewire\Admin\SettingsManager;
use App\Livewire\Admin\UsersManager;
use App\Livewire\BookingLookup;
use App\Livewire\Buyer\MyBookings;
use App\Livewire\ReservePage;
use App\Livewire\ShowRooms;
use App\Models\Building;
use App\Models\Room;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $buildings = Building::query()
        ->active()
        ->withCount([
            'rooms as available_rooms_count' => fn ($query) => $query->where('is_available', true),
        ])
        ->orderBy('name')
        ->get();
    $availableRooms = Room::query()
        ->where('is_available', true)
        ->whereHas('building', fn ($query) => $query->where('is_active', true));
    $featuredRooms = (clone $availableRooms)
        ->with('building')
        ->orderBy('room_price')
        ->limit(3)
        ->get();

    return view('index', [
        'buildings' => $buildings,
        'featuredRooms' => $featuredRooms,
        'activeBuildings' => $buildings->count(),
        'readyRooms' => (clone $availableRooms)->count(),
        'startingRate' => (clone $availableRooms)->min('room_price'),
        'currency' => Setting::getValue('currency_symbol', '$'),
        'defaultCheckIn' => Setting::getValue('default_check_in_time', '14:00'),
    ]);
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

Route::get('/my-bookings', MyBookings::class)->middleware('auth')->name('my-bookings');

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
