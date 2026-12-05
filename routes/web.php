<?php

use App\Livewire\Admin\BuildingsManager;
use App\Livewire\Admin\RoomsManager;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('index');
})->name('home');

Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', function () {
        return redirect()->to('/admin/buildings');
    });
    Route::get('/buildings', BuildingsManager::class)->name('admin.buildings');
    Route::get('/rooms', RoomsManager::class)->name('admin.rooms');
});

// Ensure /admin/statuses is not accessible (Issue #4 AC)
Route::get('/admin/statuses', function () {
    abort(404);
})->middleware(['auth', 'admin']);
