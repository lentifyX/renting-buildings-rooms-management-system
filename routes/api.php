<?php

use App\Http\Controllers\Api\Admin\AdminBuildingController;
use App\Http\Controllers\Api\Admin\AdminReservationController;
use App\Http\Controllers\Api\Admin\AdminRoomController;
use App\Http\Controllers\Api\Admin\AdminSettingController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\Auth\AuthApiController;
use App\Http\Controllers\Api\Buyer\BuyerReservationController;
use App\Http\Controllers\Api\Public\PublicBuildingController;
use App\Http\Controllers\Api\Public\PublicReservationController;
use App\Http\Controllers\Api\Public\PublicRoomController;
use App\Http\Controllers\Api\Public\PublicSettingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthApiController::class, 'register']);
    Route::post('/login', [AuthApiController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthApiController::class, 'logout']);
        Route::get('/me', [AuthApiController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Public API
Route::get('/settings/public', [PublicSettingController::class, 'index']);
Route::get('/buildings', [PublicBuildingController::class, 'index']);
Route::get('/rooms', [PublicRoomController::class, 'index']);
Route::get('/rooms/{id}', [PublicRoomController::class, 'show']);
Route::get('/reservations/lookup/{bookingCode}', [PublicReservationController::class, 'lookup']);

Route::prefix('buyer')->middleware('auth:sanctum')->group(function () {
    Route::get('/reservations', [BuyerReservationController::class, 'index']);
    Route::get('/reservations/{bookingCode}', [BuyerReservationController::class, 'show']);
    Route::patch('/reservations/{bookingCode}/cancel', [BuyerReservationController::class, 'cancel']);
});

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

    Route::get('/users', [AdminUserController::class, 'index']);
    Route::post('/users', [AdminUserController::class, 'store']);
    Route::get('/users/{user}', [AdminUserController::class, 'show']);
    Route::put('/users/{user}', [AdminUserController::class, 'update']);
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);

    Route::get('/settings', [AdminSettingController::class, 'index']);
    Route::put('/settings', [AdminSettingController::class, 'update']);

    Route::get('/reservations', [AdminReservationController::class, 'index']);
    Route::post('/reservations', [AdminReservationController::class, 'store']);
    Route::get('/reservations/{reservation}', [AdminReservationController::class, 'show']);
    Route::put('/reservations/{reservation}', [AdminReservationController::class, 'update']);
    Route::patch('/reservations/{reservation}/status', [AdminReservationController::class, 'updateStatus']);
    Route::delete('/reservations/{reservation}', [AdminReservationController::class, 'destroy']);
});
