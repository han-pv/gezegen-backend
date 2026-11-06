<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/register
     * Create a new tourist account and give back a token.
     */
    public function register(Request $request)
    {
        // 1. Check the input
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|min:3|max:30|alpha_dash|unique:users,username',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // 2. Save the user, field by field
        $user = new User();
        $user->name = $request->input('name');
        $user->username = $request->input('username');
        $user->password = $request->input('password'); // the "hashed" cast hashes it
        $user->save();

        // 3. Make a token (Sanctum saves a hashed copy in personal_access_tokens)
        $token = $user->createToken('api')->plainTextToken;

        // 4. Send the user and the plain token. This is the ONLY time the plain token is shown.
        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    /**
     * POST /api/login
     * Check username + password, and give back a new token.
     */
    public function login(Request $request)
    {
        // 1. Check the input
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // 2. Find the user by username
        $user = User::query()
            ->where('username', $request->input('username'))
            ->first();

        // 3. No user, or wrong password? Stop here.
        if ($user === null || !Hash::check($request->input('password'), $user->password)) {
            return response()->json([
                'message' => 'Username or password is wrong.',
            ], 401);
        }

        // 4. Make a token
        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ]);
    }

    /**
     * GET /api/me   (needs a token)
     * Who am I? Sanctum already found the user from the token.
     */
    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    /**
     * POST /api/logout   (needs a token)
     * Delete the token used for this request. It will not work anymore.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out.',
        ]);
    }
}
