<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    /**
     * GET /admin/roles
     */
    public function index()
    {
        return view('admin.roles.index', [
            'roles' => Role::query()->withCount('admins')->orderByDesc('is_super')->orderBy('name')->get(),
        ]);
    }

    /**
     * GET /admin/roles/create
     */
    public function create()
    {
        return view('admin.roles.form', $this->formData(new Role()));
    }

    /**
     * POST /admin/roles
     */
    public function store(Request $request)
    {
        $request->validate($this->rules());

        $role = new Role();
        $this->save($role, $request);

        return redirect()->route('admin.roles.index')->with('success', 'Role created.');
    }

    /**
     * GET /admin/roles/{role}/edit
     */
    public function edit(Role $role)
    {
        if ($role->is_super) {
            return redirect()->route('admin.roles.index')->with('error', 'The Super Admin role cannot be changed.');
        }

        return view('admin.roles.form', $this->formData($role));
    }

    /**
     * PUT /admin/roles/{role}
     */
    public function update(Request $request, Role $role)
    {
        abort_if($role->is_super, 403, 'The Super Admin role cannot be changed.');

        $request->validate($this->rules($role));

        $this->save($role, $request);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated.');
    }

    /**
     * DELETE /admin/roles/{role}
     * A role that still has staff cannot be deleted.
     */
    public function destroy(Role $role)
    {
        abort_if($role->is_super, 403, 'The Super Admin role cannot be deleted.');

        if ($role->admins()->exists()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'This role still has staff. Give them another role first.');
        }

        $role->delete(); // its permission rows go with it (cascade)

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }

    private function rules(?Role $role = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'array',
            'permissions.*.*' => 'string',
        ];
    }

    private function formData(Role $role): array
    {
        $actor = Auth::guard('admin')->user();
        $sections = config('permissions.sections');

        // Which boxes may this admin tick? Only the ones this admin has too (a Super Admin may tick all).
        $grantable = [];
        foreach ($sections as $key => $section) {
            foreach ($section['actions'] as $action) {
                $grantable[$key][$action] = $actor->hasPermission($key, $action);
            }
        }

        return [
            'role' => $role,
            'sections' => $sections,
            'actions' => config('permissions.actions'),
            'granted' => $role->exists ? $role->permissionMap() : [],
            'grantable' => $grantable,
        ];
    }

    /**
     * Save name, description and the ticked boxes.
     *
     * Safety rule: you cannot give a permission you do not have yourself (otherwise a person who may edit roles
     * could make their own role all-powerful). A box you cannot tick keeps the value it already had.
     */
    private function save(Role $role, Request $request): void
    {
        $actor = Auth::guard('admin')->user();
        $submitted = (array) $request->input('permissions', []);
        $existing = $role->exists ? $role->permissionMap() : [];

        $rows = [];
        foreach (config('permissions.sections') as $section => $info) {
            foreach ($info['actions'] as $action) {
                $ticked = $actor->hasPermission($section, $action)
                    ? in_array($action, (array) ($submitted[$section] ?? []), true)
                    : in_array($action, $existing[$section] ?? [], true);

                if ($ticked) {
                    $rows[] = ['section' => $section, 'action' => $action];
                }
            }
        }

        DB::transaction(function () use ($role, $request, $rows) {
            $role->name = $request->input('name');
            $role->description = $request->input('description');
            $role->save();

            RolePermission::query()->where('role_id', $role->id)->delete();

            foreach ($rows as $row) {
                $permission = new RolePermission();
                $permission->role_id = $role->id;
                $permission->section = $row['section'];
                $permission->action = $row['action'];
                $permission->save();
            }
        });
    }
}
