<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class ProfileController extends Controller
{
    /**
     * PUT /api/profile   (needs a token)
     * Change name and phone.
     */
    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
        ]);

        $user = $request->user();
        $user->name = $request->input('name');
        $user->phone = $request->input('phone');
        $user->save();

        return new UserResource($user);
    }

    /**
     * POST /api/profile/avatar   (needs a token, body = multipart/form-data)
     * Save a new picture. The old one is deleted.
     */
    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048', // max is in kilobytes
        ]);

        $user = $request->user();

        // Put the file in storage/app/public/avatars with a random name.
        // $path = $request->file('avatar')->toWebp(quality: 80)->store('avatars', 'public');

        $path = $request->image('avatar')
            ->cover(400, 400)
            ->toWebp()
            ->storePublicly('avatars', 'public');

        // Remove the old file, so the disk does not fill with pictures nobody uses.
        if ($user->avatar !== null) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = $path;
        $user->save();

        return new UserResource($user);
    }

    /**
     * DELETE /api/profile/avatar   (needs a token)
     */
    public function destroyAvatar(Request $request)
    {
        $user = $request->user();

        if ($user->avatar !== null) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
            $user->save();
        }

        return new UserResource($user);
    }

    /**
     * PUT /api/profile/password   (needs a token)
     * Change the password. The old password is required.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string|current_password', // checks the logged-in user's password
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ]);

        $user = $request->user();
        $user->password = $request->input('password'); // the "hashed" cast hashes it
        $user->save();

        // Log out every OTHER device. This device keeps its token.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json([
            'message' => 'Password changed.',
        ]);
    }
}
