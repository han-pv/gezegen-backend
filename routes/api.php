<?php

use App\Http\Controllers\Api\AirportController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\FlightController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\HotelBookingController;
use App\Http\Controllers\Api\HotelController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\RoomController;
use Illuminate\Support\Facades\Route;

/*
| Every URL here starts with /api (Laravel adds it).
| Open routes: anyone can read cities, hotels, rooms, reviews, airports and flights (GET only).
| Locked routes: the request must carry "Authorization: Bearer <token>".
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Open: reading only
Route::get('/cities', [CityController::class, 'index']);
Route::get('/cities/{city:slug}', [CityController::class, 'show']);
Route::get('/airports', [AirportController::class, 'index']);
Route::get('/flights', [FlightController::class, 'index']);
Route::get('/flights/{flight}', [FlightController::class, 'show']);
Route::get('/hotels', [HotelController::class, 'index']);
Route::get('/hotels/{hotel:slug}', [HotelController::class, 'show']);
Route::get('/hotels/{hotel:slug}/reviews', [ReviewController::class, 'index']);
Route::get('/hotels/{hotel:slug}/rooms', [RoomController::class, 'index']);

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

    // Bookings: always the logged-in user's own. {booking:code} = the code like GZ-7K3M9Q, not the id.
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings/{booking:code}', [BookingController::class, 'show']);
    Route::post('/bookings/{booking:code}/pay', [BookingController::class, 'pay']);
    Route::post('/bookings/{booking:code}/cancel', [BookingController::class, 'cancel']);

    // Hotel bookings: same flow as flights (pending -> pay within 5 minutes -> confirmed). Code like GH-7K3M9Q.
    Route::get('/hotel-bookings', [HotelBookingController::class, 'index']);
    Route::post('/hotel-bookings', [HotelBookingController::class, 'store']);
    Route::get('/hotel-bookings/{booking:code}', [HotelBookingController::class, 'show']);
    Route::post('/hotel-bookings/{booking:code}/pay', [HotelBookingController::class, 'pay']);
    Route::post('/hotel-bookings/{booking:code}/cancel', [HotelBookingController::class, 'cancel']);

    // Writing reviews needs a login
    Route::post('/hotels/{hotel:slug}/reviews', [ReviewController::class, 'store']);
    Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply']);
    Route::put('/reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
});
