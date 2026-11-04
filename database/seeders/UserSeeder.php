<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * API test user: tourist / password
     */
    public function run(): void
    {
        $user = new User();
        $user->name = 'Test Tourist';
        $user->username = 'tourist';
        $user->password = 'password';
        $user->save();
    }
}
