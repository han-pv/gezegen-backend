<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * GET /admin/profile
     * The logged-in admin's own page.
     */
    public function show()
    {
        return view('admin.profile', [
            'admin' => Auth::guard('admin')->user(),
        ]);
    }

    /**
     * PUT /admin/profile/password
     * Change the password. The current password is required.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string|current_password:admin', // checks the logged-in ADMIN's password
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ]);

        $admin = Auth::guard('admin')->user();
        $admin->password = $request->input('password'); // the "hashed" cast hashes it
        $admin->save();

        return redirect()->route('admin.profile')->with('success', 'Password changed.');
    }
}
