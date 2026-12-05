<?php

use App\Http\Controllers\Api\Admin\AdminRoomController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/rooms', [AdminRoomController::class, 'index']);
    Route::post('/rooms', [AdminRoomController::class, 'store']);
    Route::get('/rooms/{room}', [AdminRoomController::class, 'show']);
    Route::put('/rooms/{room}', [AdminRoomController::class, 'update']);
    Route::delete('/rooms/{room}', [AdminRoomController::class, 'destroy']);
});

