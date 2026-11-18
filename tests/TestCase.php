<?php

namespace Tests;

use App\Models\Admin;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Make a role with these boxes ticked, e.g. ['bookings' => ['view', 'update'], 'cities' => ['view']].
     */
    protected function createRole(array $permissions = [], ?string $name = null): Role
    {
        $role = new Role();
        $role->name = $name ?? 'Role '.uniqid();
        $role->save();

        foreach ($permissions as $section => $actions) {
            foreach ($actions as $action) {
                $permission = new RolePermission();
                $permission->role_id = $role->id;
                $permission->section = $section;
                $permission->action = $action;
                $permission->save();
            }
        }

        return $role;
    }

    /**
     * Make an admin (password: "password"). Super Admin by default (the role comes from the roles migration).
     * Pass $permissions to get a limited admin instead: createAdmin(['cities' => ['view']]).
     */
    protected function createAdmin(array $permissions = [], bool $super = true, string $username = 'admin', bool $active = true): Admin
    {
        $role = ($super && $permissions === [])
            ? Role::query()->where('is_super', true)->firstOrFail()
            : $this->createRole($permissions);

        $admin = new Admin();
        $admin->name = ucfirst($username);
        $admin->username = $username;
        $admin->password = 'password';
        $admin->role_id = $role->id;
        $admin->is_active = $active;
        $admin->save();

        return $admin;
    }

    /**
     * Log in as an admin with only these permissions (empty = Super Admin).
     */
    protected function actingAsAdmin(array $permissions = [], string $username = 'admin'): Admin
    {
        $admin = $this->createAdmin($permissions, $permissions === [], $username);
        $this->actingAs($admin, 'admin');

        return $admin;
    }
}
