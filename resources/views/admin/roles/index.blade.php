@extends('admin.layouts.app')

@section('title', 'Roles')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 mb-1">Roles</h1>
            <div class="text-muted">A role decides what a staff member can see and do. Give each staff member one role.</div>
        </div>
        @adminCan('roles', 'create')
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New role</a>
        @endadminCan
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Staff</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                        <tr>
                            <td>
                                {{ $role->name }}
                                @if($role->is_super)<span class="badge text-bg-dark ms-1">All rights</span>@endif
                            </td>
                            <td class="text-muted">{{ $role->description }}</td>
                            <td>{{ $role->admins_count }}</td>
                            <td class="text-end">
                                @unless($role->is_super)
                                    <div class="d-inline-flex gap-1">
                                        @adminCan('roles', 'update')
                                            <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        @endadminCan
                                        @adminCan('roles', 'delete')
                                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete this role?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endadminCan
                                    </div>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
