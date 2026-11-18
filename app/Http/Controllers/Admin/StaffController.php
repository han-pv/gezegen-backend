<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    /**
     * GET /admin/staff
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = Admin::query()->with('role')->orderBy('name');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')->orWhere('username', 'like', '%'.$search.'%');
            });
        }

        return view('admin.staff.index', [
            'staff' => $query->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    /**
     * GET /admin/staff/create
     */
    public function create()
    {
        return view('admin.staff.form', [
            'member' => new Admin(),
            'roles' => $this->assignableRoles(),
        ]);
    }

    /**
     * POST /admin/staff
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|min:3|max:30|alpha_dash|unique:admins,username',
            'role_id' => ['required', Rule::in($this->assignableRoles()->pluck('id')->all())],
            'password' => 'required|string|min:8|confirmed',
            'is_active' => 'boolean',
        ]);

        $member = new Admin();
        $member->name = $request->input('name');
        $member->username = $request->input('username');
        $member->role_id = $request->input('role_id');
        $member->password = $request->input('password'); // the "hashed" cast hashes it
        $member->is_active = $request->boolean('is_active');
        $member->save();

        return redirect()->route('admin.staff.index')->with('success', 'Staff member created.');
    }

    /**
     * GET /admin/staff/{member}/edit
     */
    public function edit(Admin $member)
    {
        $this->abortIfNotAllowedToTouch($member);

        return view('admin.staff.form', [
            'member' => $member,
            'roles' => $this->assignableRoles($member),
        ]);
    }

    /**
     * PUT /admin/staff/{member}
     * Leave the password empty to keep the old one.
     */
    public function update(Request $request, Admin $member)
    {
        $this->abortIfNotAllowedToTouch($member);

        $isSelf = $member->id === Auth::guard('admin')->id();

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash', Rule::unique('admins', 'username')->ignore($member->id)],
            'role_id' => ['required', Rule::in($this->assignableRoles($member)->pluck('id')->all())],
            'password' => 'nullable|string|min:8|confirmed',
            'is_active' => 'boolean',
        ]);

        // You cannot change your own role or switch yourself off (use the other staff pages or ask a colleague).
        $roleId = $isSelf ? $member->role_id : (int) $request->input('role_id');
        $active = $isSelf ? true : $request->boolean('is_active');

        $newRole = Role::query()->find($roleId);
        $staysSuper = $newRole?->is_super && $active;

        if ($member->isLastActiveSuper() && ! $staysSuper) {
            throw ValidationException::withMessages([
                'role_id' => 'This is the last active Super Admin. Make someone else a Super Admin first.',
            ]);
        }

        $member->name = $request->input('name');
        $member->username = $request->input('username');
        $member->role_id = $roleId;
        $member->is_active = $active;

        if ($request->filled('password')) {
            $member->password = $request->input('password');
        }

        $member->save();

        return redirect()->route('admin.staff.index')->with('success', 'Staff member updated.');
    }

    /**
     * DELETE /admin/staff/{member}
     */
    public function destroy(Admin $member)
    {
        $this->abortIfNotAllowedToTouch($member);

        if ($member->id === Auth::guard('admin')->id()) {
            return redirect()->route('admin.staff.index')->with('error', 'You cannot delete your own account.');
        }

        if ($member->isLastActiveSuper()) {
            return redirect()->route('admin.staff.index')->with('error', 'This is the last active Super Admin and cannot be deleted.');
        }

        $member->delete();

        return redirect()->route('admin.staff.index')->with('success', 'Staff member deleted.');
    }

    /**
     * Only a Super Admin may change another Super Admin.
     */
    private function abortIfNotAllowedToTouch(Admin $member): void
    {
        $actor = Auth::guard('admin')->user();

        abort_if($member->isSuper() && ! $actor->isSuper() && $member->id !== $actor->id, 403, 'Only a Super Admin can change a Super Admin.');
    }

    /**
     * Roles the logged-in admin may give. Only a Super Admin may hand out the Super Admin role.
     * The member's current role is always in the list (so editing a Super Admin keeps working).
     */
    private function assignableRoles(?Admin $member = null)
    {
        $actor = Auth::guard('admin')->user();

        return Role::query()
            ->when(! $actor->isSuper(), fn ($q) => $q->where(function ($q) use ($member) {
                $q->where('is_super', false)->orWhere('id', $member?->role_id);
            }))
            ->orderByDesc('is_super')
            ->orderBy('name')
            ->get();
    }
}
