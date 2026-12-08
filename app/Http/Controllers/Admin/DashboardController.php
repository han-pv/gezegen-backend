<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\City;
use App\Models\Flight;
use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    /**
     * GET /admin   (open to every admin)
     * Cards: only for the sections the admin's role may view.
     */
    public function index()
    {
        $admin = Auth::guard('admin')->user();

        // [title, how to count it, route name, icon, permission section]
        $cards = [
            ['Bookings', fn () => Booking::count(), 'admin.bookings.index', 'bi-ticket-perforated', 'bookings'],
            ['Hotel bookings', fn () => HotelBooking::count(), 'admin.hotel-bookings.index', 'bi-calendar-check', 'hotel_bookings'],
            ['Upcoming flights', fn () => Flight::where('departs_at', '>', now())->count(), 'admin.flights.index', 'bi-airplane', 'flights'],
            ['Airports', fn () => Airport::count(), 'admin.airports.index', 'bi-geo', 'airports'],
            ['Users', fn () => User::count(), 'admin.users.index', 'bi-people', 'users'],
            ['Cities', fn () => City::count(), 'admin.cities.index', 'bi-geo-alt', 'cities'],
            ['Hotels', fn () => Hotel::count(), 'admin.hotels.index', 'bi-building', 'hotels'],
            ['Reviews', fn () => Review::whereNull('parent_id')->count(), 'admin.reviews.index', 'bi-chat-square-text', 'reviews'],
            ['Roles', fn () => Role::count(), 'admin.roles.index', 'bi-shield-lock', 'roles'],
        ];

        $counts = [];
        foreach ($cards as [$title, $count, $routeName, $icon, $section]) {
            if (Route::has($routeName) && $admin->hasPermission($section, 'view')) {
                $counts[] = [$title, $count(), $routeName, $icon];
            }
        }

        return view('admin.dashboard', ['counts' => $counts]);
    }
}
