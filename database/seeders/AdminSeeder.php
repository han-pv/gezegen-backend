<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Admin panel login: admin / password
     */
    public function run(): void
    {
        $admin = new Admin();
        $admin->name = 'Admin';
        $admin->username = 'admin';
        $admin->password = 'password'; // hashed by the "hashed" cast
        $admin->save();
    }
}
