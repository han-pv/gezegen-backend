<?php

use App\Http\Controllers\Admin\AirportController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\FlightController;
use App\Http\Controllers\Admin\TrashController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HotelBookingController;
use App\Http\Controllers\Admin\HotelController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
| Admin panel (Blade). Every URL starts with /admin, every route name with "admin.".
| Login is a session + cookie, NOT Sanctum. Sanctum is only for the API.
|
| Every page is locked by the admin's ROLE:  ->middleware($can('cities', 'view'))  means
| "the role must have the View box ticked for Cities" (see config/permissions.php).
| The dashboard and "My profile" are open to every logged-in admin.
*/

$can = fn (string $section, string $action) => 'admin.can:'.$section.','.$action;

Route::prefix('admin')->name('admin.')->group(function () use ($can) {

    // Only for people who are NOT logged in
    Route::middleware('admin.guest')->group(function () {
        Route::get('/login', [LoginController::class, 'show'])->name('login');
        Route::post('/login', [LoginController::class, 'login']);
    });

    // Only for logged-in admins
    Route::middleware('admin.auth')->group(function () use ($can) {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        // Cities
        Route::get('/cities', [CityController::class, 'index'])->name('cities.index')->middleware($can('cities', 'view'));
        Route::get('/cities/create', [CityController::class, 'create'])->name('cities.create')->middleware($can('cities', 'create'));
        Route::post('/cities', [CityController::class, 'store'])->name('cities.store')->middleware($can('cities', 'create'));
        Route::get('/cities/{city}/edit', [CityController::class, 'edit'])->name('cities.edit')->middleware($can('cities', 'update'));
        Route::put('/cities/{city}', [CityController::class, 'update'])->name('cities.update')->middleware($can('cities', 'update'));
        Route::delete('/cities/{city}', [CityController::class, 'destroy'])->name('cities.destroy')->middleware($can('cities', 'delete'));

        // Hotels
        Route::get('/hotels', [HotelController::class, 'index'])->name('hotels.index')->middleware($can('hotels', 'view'));
        Route::get('/hotels/create', [HotelController::class, 'create'])->name('hotels.create')->middleware($can('hotels', 'create'));
        Route::post('/hotels', [HotelController::class, 'store'])->name('hotels.store')->middleware($can('hotels', 'create'));
        Route::get('/hotels/{hotel}/edit', [HotelController::class, 'edit'])->name('hotels.edit')->middleware($can('hotels', 'update'));
        Route::put('/hotels/{hotel}', [HotelController::class, 'update'])->name('hotels.update')->middleware($can('hotels', 'update'));
        Route::delete('/hotels/{hotel}', [HotelController::class, 'destroy'])->name('hotels.destroy')->middleware($can('hotels', 'delete'));

        // Rooms of a hotel (part of the hotel: seeing them needs Hotels "View", changing them Hotels "Update")
        Route::get('/hotels/{hotel}/rooms', [RoomController::class, 'index'])->name('rooms.index')->middleware($can('hotels', 'view'));
        Route::get('/hotels/{hotel}/rooms/create', [RoomController::class, 'create'])->name('rooms.create')->middleware($can('hotels', 'update'));
        Route::post('/hotels/{hotel}/rooms', [RoomController::class, 'store'])->name('rooms.store')->middleware($can('hotels', 'update'));
        Route::get('/hotels/{hotel}/rooms/{room}/edit', [RoomController::class, 'edit'])->name('rooms.edit')->middleware($can('hotels', 'update'))->scopeBindings();
        Route::put('/hotels/{hotel}/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update')->middleware($can('hotels', 'update'))->scopeBindings();
        Route::delete('/hotels/{hotel}/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy')->middleware($can('hotels', 'update'))->scopeBindings();

        // Airports
        Route::get('/airports', [AirportController::class, 'index'])->name('airports.index')->middleware($can('airports', 'view'));
        Route::get('/airports/create', [AirportController::class, 'create'])->name('airports.create')->middleware($can('airports', 'create'));
        Route::post('/airports', [AirportController::class, 'store'])->name('airports.store')->middleware($can('airports', 'create'));
        Route::get('/airports/{airport}/edit', [AirportController::class, 'edit'])->name('airports.edit')->middleware($can('airports', 'update'));
        Route::put('/airports/{airport}', [AirportController::class, 'update'])->name('airports.update')->middleware($can('airports', 'update'));
        Route::delete('/airports/{airport}', [AirportController::class, 'destroy'])->name('airports.destroy')->middleware($can('airports', 'delete'));

        // Flights
        Route::get('/flights', [FlightController::class, 'index'])->name('flights.index')->middleware($can('flights', 'view'));
        Route::get('/flights/create', [FlightController::class, 'create'])->name('flights.create')->middleware($can('flights', 'create'));
        Route::post('/flights', [FlightController::class, 'store'])->name('flights.store')->middleware($can('flights', 'create'));
        Route::get('/flights/{flight}', [FlightController::class, 'show'])->name('flights.show')->middleware($can('flights', 'view'));
        Route::get('/flights/{flight}/edit', [FlightController::class, 'edit'])->name('flights.edit')->middleware($can('flights', 'update'));
        Route::put('/flights/{flight}', [FlightController::class, 'update'])->name('flights.update')->middleware($can('flights', 'update'));
        Route::delete('/flights/{flight}', [FlightController::class, 'destroy'])->name('flights.destroy')->middleware($can('flights', 'delete'));

        // Bookings (customers make them in the API; staff can look, cancel and clean up)
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index')->middleware($can('bookings', 'view'));
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show')->middleware($can('bookings', 'view'));
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel')->middleware($can('bookings', 'update'));
        Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy')->middleware($can('bookings', 'delete'));

        // Hotel bookings (customers make them in the API; staff can look, cancel and clean up)
        Route::get('/hotel-bookings', [HotelBookingController::class, 'index'])->name('hotel-bookings.index')->middleware($can('hotel_bookings', 'view'));
        Route::get('/hotel-bookings/{booking}', [HotelBookingController::class, 'show'])->name('hotel-bookings.show')->middleware($can('hotel_bookings', 'view'));
        Route::post('/hotel-bookings/{booking}/cancel', [HotelBookingController::class, 'cancel'])->name('hotel-bookings.cancel')->middleware($can('hotel_bookings', 'update'));
        Route::delete('/hotel-bookings/{booking}', [HotelBookingController::class, 'destroy'])->name('hotel-bookings.destroy')->middleware($can('hotel_bookings', 'delete'));

        // Trash: bookings, hotel bookings, flights, airports. The permission ("Delete" of that section) is checked inside the controller.
        Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
        Route::post('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore')->whereNumber('id');
        Route::delete('/trash/{type}/{id}', [TrashController::class, 'forceDelete'])->name('trash.force-delete')->whereNumber('id');

        // Users (tourists)
        Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware($can('users', 'view'));
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show')->middleware($can('users', 'view'));
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->middleware($can('users', 'delete'));

        // Reviews
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index')->middleware($can('reviews', 'view'));
        Route::get('/reviews/{review}', [ReviewController::class, 'show'])->name('reviews.show')->middleware($can('reviews', 'view'));
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy')->middleware($can('reviews', 'delete'));

        // Staff (people who log in to this panel)
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index')->middleware($can('staff', 'view'));
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create')->middleware($can('staff', 'create'));
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store')->middleware($can('staff', 'create'));
        Route::get('/staff/{member}/edit', [StaffController::class, 'edit'])->name('staff.edit')->middleware($can('staff', 'update'));
        Route::put('/staff/{member}', [StaffController::class, 'update'])->name('staff.update')->middleware($can('staff', 'update'));
        Route::delete('/staff/{member}', [StaffController::class, 'destroy'])->name('staff.destroy')->middleware($can('staff', 'delete'));

        // Roles
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index')->middleware($can('roles', 'view'));
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create')->middleware($can('roles', 'create'));
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store')->middleware($can('roles', 'create'));
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit')->middleware($can('roles', 'update'));
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update')->middleware($can('roles', 'update'));
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy')->middleware($can('roles', 'delete'));
    });

});
