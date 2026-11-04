<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    /**
     * GET /admin
     */
    public function index()
    {
        return view('admin.dashboard');
    }
}
