<?php

use App\Livewire\Admin\RoomsManager;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', function () {
        return redirect()->to('/admin/rooms');
    });
    Route::get('/rooms', RoomsManager::class)->name('admin.rooms');
});

Route::get('/admin/statuses', function () {
    abort(404);
})->middleware(['auth', 'admin']);

