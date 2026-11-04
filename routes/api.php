<?php

use App\Http\Controllers\Api\CityController;
use Illuminate\Support\Facades\Route;

/*
| Every URL here starts with /api (Laravel adds it).
| These routes are OPEN for now. docs/build-auth-step-by-step.html locks them with a token (step 8).
*/

Route::get('/cities', [CityController::class, 'index']);
Route::get('/cities/{city:slug}', [CityController::class, 'show']);
