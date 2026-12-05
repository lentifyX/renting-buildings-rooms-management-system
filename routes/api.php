<?php

use App\Http\Controllers\Api\Admin\AdminBuildingController;
use App\Http\Controllers\Api\Admin\AdminRoomController;
use App\Http\Controllers\Api\Public\PublicBuildingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Public API
Route::get('/buildings', [PublicBuildingController::class, 'index']);

// Admin API
Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/buildings', [AdminBuildingController::class, 'index']);
    Route::post('/buildings', [AdminBuildingController::class, 'store']);
    Route::get('/buildings/{building}', [AdminBuildingController::class, 'show']);
    Route::put('/buildings/{building}', [AdminBuildingController::class, 'update']);
    Route::delete('/buildings/{building}', [AdminBuildingController::class, 'destroy']);

    Route::get('/rooms', [AdminRoomController::class, 'index']);
    Route::post('/rooms', [AdminRoomController::class, 'store']);
    Route::get('/rooms/{room}', [AdminRoomController::class, 'show']);
    Route::put('/rooms/{room}', [AdminRoomController::class, 'update']);
    Route::delete('/rooms/{room}', [AdminRoomController::class, 'destroy']);

    // Explicitly ensure statuses endpoints do not exist by not defining them.
});

