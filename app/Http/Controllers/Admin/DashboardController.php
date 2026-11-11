<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\User;

class DashboardController extends Controller
{
    /**
     * GET /admin
     * Numbers for the cards: [title, count, route name, icon].
     */
    public function index()
    {
        return view('admin.dashboard', [
            'counts' => [
                ['Users', User::count(), 'admin.users.index', 'bi-people'],
                ['Cities', City::count(), 'admin.cities.index', 'bi-geo-alt'],
                ['Hotels', Hotel::count(), 'admin.hotels.index', 'bi-building'],
                ['Reviews', Review::whereNull('parent_id')->count(), 'admin.reviews.index', 'bi-chat-square-text'],
            ],
        ]);
    }
}
