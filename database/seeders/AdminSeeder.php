<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Admin panel login: admin / password  (a Super Admin)
     * The Super Admin role itself is created by the roles migration.
     */
    public function run(): void
    {
        $admin = new Admin();
        $admin->name = 'Admin';
        $admin->username = 'admin';
        $admin->password = 'password'; // hashed by the "hashed" cast
        $admin->role_id = Role::query()->where('is_super', true)->value('id');
        $admin->is_active = true;
        $admin->save();
    }
}
