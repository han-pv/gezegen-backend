<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * GET /admin/login
     */
    public function show()
    {
        return view('admin.login');
    }

    /**
     * POST /admin/login
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $credentials = [
            'username' => $request->input('username'),
            'password' => $request->input('password'),
        ];

        // attempt() finds the admin by username, checks the password hash,
        // and if it is right, saves the admin id in the session.
        if (! Auth::guard('admin')->attempt($credentials)) {
            return back()
                ->withErrors(['username' => 'Username or password is wrong.'])
                ->onlyInput('username');
        }

        // New session id after login (protects against session fixation).
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * POST /admin/logout
     */
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
