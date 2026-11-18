<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * GET /admin/users
     * All tourists, newest first, with their number of reviews. Search in name, username, phone.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = User::query()->withCount('reviews')->latest('id');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        return view('admin.users.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    /**
     * GET /admin/users/{user}
     * Profile page: data, avatar, active logins (tokens) and everything the user wrote (with photos).
     */
    public function show(User $user)
    {
        $reviews = $user->reviews()
            ->with(['hotel', 'images', 'parent.user'])
            ->latest()
            ->get();

        return view('admin.users.show', [
            'user' => $user,
            'reviews' => $reviews,
            'tokensCount' => $user->tokens()->count(),
        ]);
    }

    /**
     * DELETE /admin/users/{user}
     * Deletes the user, avatar, tokens, reviews, replies and their photo files.
     */
    public function destroy(User $user)
    {
        // Seats are held by this user: cancel the bookings first, so the seats go back to the flights.
        if ($user->hasActiveBookings()) {
            return redirect()->route('admin.users.show', $user)
                ->with('error', 'This user has active bookings. Cancel them first.');
        }

        $user->deleteWithFiles();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}
