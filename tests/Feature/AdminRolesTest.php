<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRolesTest extends TestCase
{
    use RefreshDatabase;

    private const MANAGE = [
        'staff' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete'],
    ];

    private function superRoleId(): int
    {
        return (int) Role::query()->where('is_super', true)->value('id');
    }

    /** The role's boxes as ['section' => ['action', ...]], sorted so the order of rows does not matter. */
    private function permissionsOf(Role $role): array
    {
        $map = $role->fresh()->permissionMap();

        foreach ($map as $section => $actions) {
            sort($actions);
            $map[$section] = $actions;
        }
        ksort($map);

        return $map;
    }

    public function test_the_migration_created_the_super_admin_role(): void
    {
        $role = Role::query()->where('is_super', true)->first();

        $this->assertNotNull($role);
        $this->assertSame('Super Admin', $role->name);
    }

    public function test_a_limited_admin_can_only_open_what_the_role_allows(): void
    {
        $this->actingAsAdmin(['cities' => ['view']], 'helper');

        $this->get('/admin/cities')->assertOk();
        $this->get('/admin/cities/create')->assertForbidden()->assertSee('No permission');
        $this->post('/admin/cities', ['name' => 'X', 'country' => 'Y'])->assertForbidden();
        $this->delete('/admin/cities/1')->assertForbidden();
        $this->get('/admin/hotels')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/staff')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();

        // dashboard and own profile are open to every admin
        $this->get('/admin')->assertOk();
        $this->get('/admin/profile')->assertOk();
    }

    public function test_the_menu_and_buttons_follow_the_role(): void
    {
        $this->actingAsAdmin(['cities' => ['view']], 'helper');

        $this->get('/admin/cities')
            ->assertOk()
            ->assertSee('href="'.url('/admin/cities').'"', false)
            ->assertDontSee('href="'.url('/admin/hotels').'"', false)
            ->assertDontSee('href="'.url('/admin/roles').'"', false)
            ->assertDontSee('New city');   // no Create box ticked
    }

    public function test_the_dashboard_shows_only_cards_the_role_may_view(): void
    {
        $this->actingAsAdmin(['users' => ['view']], 'helper');

        $this->get('/admin')->assertOk()->assertSee('Users')->assertDontSee('Hotels');
    }

    public function test_an_admin_without_a_role_can_do_nothing(): void
    {
        $admin = new Admin();
        $admin->name = 'No Role';
        $admin->username = 'norole';
        $admin->password = 'password';
        $admin->is_active = true;
        $admin->save();
        $this->actingAs($admin, 'admin');

        $this->get('/admin')->assertOk()->assertSee('no pages yet');
        $this->get('/admin/cities')->assertForbidden();
    }

    public function test_a_disabled_admin_cannot_log_in(): void
    {
        $this->createAdmin([], true, 'bob', false);

        $this->post('/admin/login', ['username' => 'bob', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_an_admin_who_is_switched_off_while_logged_in_is_logged_out(): void
    {
        $admin = $this->actingAsAdmin();
        $this->get('/admin')->assertOk();

        $admin->is_active = false;
        $admin->save();

        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_super_admin_creates_a_role_with_the_ticked_boxes(): void
    {
        $this->actingAsAdmin();

        $this->post('/admin/roles', [
            'name' => 'Support',
            'description' => 'Answers customers',
            'permissions' => [
                'bookings' => ['view', 'update', 'bogus-action'],  // unknown action is ignored
                'cities' => ['view', 'delete'],
                'users' => ['view', 'create'],                      // users has no "create": ignored
                'nonsense' => ['view'],                             // unknown section: ignored
            ],
        ])->assertRedirect('/admin/roles');

        $role = Role::query()->where('name', 'Support')->firstOrFail();

        $this->assertEquals([
            'bookings' => ['update', 'view'],
            'cities' => ['delete', 'view'],
            'users' => ['view'],
        ], $this->permissionsOf($role));
        $this->assertFalse($role->is_super);

        // edit: the old boxes are replaced by the new ones
        $this->put('/admin/roles/'.$role->id, [
            'name' => 'Support',
            'permissions' => ['hotels' => ['view']],
        ])->assertRedirect('/admin/roles');

        $this->assertEquals(['hotels' => ['view']], $this->permissionsOf($role));
    }

    public function test_role_name_is_required_and_unique(): void
    {
        $this->actingAsAdmin();
        $this->createRole([], 'Taken');

        $this->post('/admin/roles', ['name' => ''])->assertSessionHasErrors('name');
        $this->post('/admin/roles', ['name' => 'Taken'])->assertSessionHasErrors('name');
    }

    public function test_the_role_form_page_lists_the_sections(): void
    {
        $this->actingAsAdmin();

        $this->get('/admin/roles/create')->assertOk()->assertSee('Bookings')->assertSee('Airports')->assertSee('Staff');
        $this->get('/admin/roles')->assertOk()->assertSee('Super Admin')->assertSee('All rights');
    }

    public function test_the_super_admin_role_cannot_be_changed_or_deleted(): void
    {
        $this->actingAsAdmin();
        $id = $this->superRoleId();

        $this->get('/admin/roles/'.$id.'/edit')->assertRedirect('/admin/roles');
        $this->put('/admin/roles/'.$id, ['name' => 'Hacked'])->assertForbidden();
        $this->delete('/admin/roles/'.$id)->assertForbidden();

        $this->assertSame('Super Admin', Role::query()->find($id)->name);
    }

    public function test_a_role_with_staff_cannot_be_deleted_but_an_empty_one_can(): void
    {
        $this->actingAsAdmin();
        $used = $this->createRole(['cities' => ['view']], 'Used');
        $empty = $this->createRole([], 'Empty');
        $member = $this->createAdmin([], false, 'worker');
        $member->role_id = $used->id;
        $member->save();

        $this->delete('/admin/roles/'.$used->id)->assertRedirect('/admin/roles')->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['id' => $used->id]);

        $this->delete('/admin/roles/'.$empty->id)->assertRedirect('/admin/roles')->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['id' => $empty->id]);
    }

    public function test_super_admin_can_create_edit_and_delete_staff(): void
    {
        $this->actingAsAdmin();
        $role = $this->createRole(['cities' => ['view']], 'Viewer');

        $this->post('/admin/staff', [
            'name' => 'New Worker',
            'username' => 'worker',
            'role_id' => $role->id,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_active' => '1',
        ])->assertRedirect('/admin/staff');

        $member = Admin::query()->where('username', 'worker')->firstOrFail();
        $this->assertSame($role->id, $member->role_id);
        $this->assertTrue($member->is_active);

        $this->get('/admin/staff')->assertOk()->assertSee('New Worker')->assertSee('Viewer');

        // edit without a password keeps the old password
        $this->put('/admin/staff/'.$member->id, [
            'name' => 'Renamed Worker',
            'username' => 'worker',
            'role_id' => $role->id,
            'is_active' => '0',
        ])->assertRedirect('/admin/staff');

        $member->refresh();
        $this->assertSame('Renamed Worker', $member->name);
        $this->assertFalse($member->is_active);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('secret123', $member->password));

        $this->delete('/admin/staff/'.$member->id)->assertRedirect('/admin/staff')->assertSessionHas('success');
        $this->assertDatabaseMissing('admins', ['id' => $member->id]);
    }

    public function test_staff_is_validated(): void
    {
        $this->actingAsAdmin();
        $role = $this->createRole([], 'Any');

        $this->post('/admin/staff', ['name' => '', 'username' => 'a', 'role_id' => 999, 'password' => 'short'])
            ->assertSessionHasErrors(['name', 'username', 'role_id', 'password']);

        $this->post('/admin/staff', [
            'name' => 'Dup', 'username' => 'admin', 'role_id' => $role->id, 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('username'); // "admin" is taken by the logged-in Super Admin
    }

    public function test_you_cannot_delete_or_demote_yourself(): void
    {
        $me = $this->actingAsAdmin();
        $other = $this->createRole([], 'Other');

        $this->delete('/admin/staff/'.$me->id)->assertRedirect('/admin/staff')->assertSessionHas('error');
        $this->assertDatabaseHas('admins', ['id' => $me->id]);

        // role and active are ignored when you edit yourself
        $this->put('/admin/staff/'.$me->id, [
            'name' => 'Admin', 'username' => 'admin', 'role_id' => $other->id, 'is_active' => '0',
        ])->assertRedirect('/admin/staff');

        $me->refresh();
        $this->assertSame($this->superRoleId(), $me->role_id);
        $this->assertTrue($me->is_active);
    }

    public function test_the_last_active_super_admin_is_detected(): void
    {
        $first = $this->createAdmin([], true, 'first');
        $this->assertTrue($first->isLastActiveSuper());

        $second = $this->createAdmin([], true, 'second');
        $this->assertFalse($first->isLastActiveSuper());
        $this->assertFalse($second->isLastActiveSuper());

        $second->is_active = false;
        $second->save();
        $this->assertTrue($first->isLastActiveSuper());

        $limited = $this->createAdmin(['cities' => ['view']], false, 'limited');
        $this->assertFalse($limited->isLastActiveSuper());
    }

    public function test_a_staff_manager_cannot_hand_out_or_touch_the_super_admin_role(): void
    {
        $this->actingAsAdmin(self::MANAGE, 'manager');
        $normal = $this->createRole([], 'Normal');
        $boss = $this->createAdmin([], true, 'boss');

        // the form does not offer the Super Admin role
        $this->get('/admin/staff/create')->assertOk()->assertDontSee('Super Admin');

        // sending its id anyway is rejected
        $this->post('/admin/staff', [
            'name' => 'Sneaky', 'username' => 'sneaky', 'role_id' => $this->superRoleId(),
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('admins', ['username' => 'sneaky']);

        // a normal role is fine
        $this->post('/admin/staff', [
            'name' => 'Fine', 'username' => 'fine', 'role_id' => $normal->id,
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect('/admin/staff');

        // a Super Admin cannot be edited, changed or deleted by a non-super
        $this->get('/admin/staff/'.$boss->id.'/edit')->assertForbidden();
        $this->put('/admin/staff/'.$boss->id, ['name' => 'X', 'username' => 'boss', 'role_id' => $normal->id])->assertForbidden();
        $this->delete('/admin/staff/'.$boss->id)->assertForbidden();
        $this->assertDatabaseHas('admins', ['id' => $boss->id, 'role_id' => $this->superRoleId()]);
    }

    public function test_you_cannot_give_a_role_a_permission_you_do_not_have(): void
    {
        // The manager may edit roles, but holds only cities.view himself
        $this->actingAsAdmin(self::MANAGE + ['cities' => ['view']], 'manager');

        $this->post('/admin/roles', [
            'name' => 'Greedy',
            'permissions' => ['cities' => ['view', 'delete'], 'bookings' => ['view'], 'staff' => ['delete']],
        ])->assertRedirect('/admin/roles');

        $greedy = Role::query()->where('name', 'Greedy')->firstOrFail();
        $this->assertEquals(['cities' => ['view'], 'staff' => ['delete']], $this->permissionsOf($greedy));
        // cities.delete and bookings.view were dropped; staff.delete is allowed because the manager has it
    }

    public function test_permissions_you_cannot_tick_keep_their_old_value_when_you_edit_a_role(): void
    {
        $role = $this->createRole(['hotels' => ['view', 'delete'], 'cities' => ['view']], 'Mixed');
        $this->actingAsAdmin(self::MANAGE + ['cities' => ['view']], 'manager');

        // the manager cannot tick hotels, so the form does not send it. The role must keep it.
        $this->put('/admin/roles/'.$role->id, [
            'name' => 'Mixed',
            'permissions' => ['cities' => []],   // the manager unticked cities.view
        ])->assertRedirect('/admin/roles');

        $this->assertEquals(['hotels' => ['delete', 'view']], $this->permissionsOf($role));
    }

    public function test_staff_and_roles_pages_are_locked_by_their_own_permissions(): void
    {
        $this->actingAsAdmin(['staff' => ['view']], 'viewer');

        $this->get('/admin/staff')->assertOk();
        $this->get('/admin/staff/create')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
    }
}
