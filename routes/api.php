<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\HotelController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

/*
| Every URL here starts with /api (Laravel adds it).
| Open routes: anyone can read cities, hotels and reviews (GET only).
| Locked routes: the request must carry "Authorization: Bearer <token>".
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Open: reading only
Route::get('/cities', [CityController::class, 'index']);
Route::get('/cities/{city:slug}', [CityController::class, 'show']);
Route::get('/hotels', [HotelController::class, 'index']);
Route::get('/hotels/{hotel:slug}', [HotelController::class, 'show']);
Route::get('/hotels/{hotel:slug}/reviews', [ReviewController::class, 'index']);

// Locked routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);

    // AI chat bot (OpenRouter)
    Route::post('/chat', [ChatController::class, 'send']);

    // Writing reviews needs a login
    Route::post('/hotels/{hotel:slug}/reviews', [ReviewController::class, 'store']);
    Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply']);
    Route::put('/reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
});
