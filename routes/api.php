<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

/*
| Every URL here starts with /api (Laravel adds it).
| These routes are OPEN for now. docs/build-auth-step-by-step.html locks them with a token (step 8).
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Locked routes: the request must carry "Authorization: Bearer <token>".
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
    
    Route::get('/cities', [CityController::class, 'index']);
    Route::get('/cities/{city:slug}', [CityController::class, 'show']);
    });
    