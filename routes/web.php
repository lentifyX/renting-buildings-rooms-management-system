<?php

use App\Livewire\Admin\BuildingsManager;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('index');
})->name('home');

Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', function () {
        return redirect()->to('/admin/buildings');
    });
    Route::get('/buildings', BuildingsManager::class)->name('admin.buildings');
});

// Ensure /admin/statuses is not accessible (Issue #4 AC)
Route::get('/admin/statuses', function () {
    abort(404);
})->middleware(['auth', 'admin']);

