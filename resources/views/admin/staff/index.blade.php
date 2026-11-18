@extends('admin.layouts.app')

@section('title', 'Staff')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 mb-1">Staff</h1>
            <div class="text-muted">People who log in to this admin panel. Their role decides what they can do.</div>
        </div>
        @adminCan('staff', 'create')
            <a href="{{ route('admin.staff.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New staff member</a>
        @endadminCan
    </div>

    <form method="GET" action="{{ route('admin.staff.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search name or username">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-dark">Search</button>
            <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staff as $member)
                        <tr>
                            <td>
                                {{ $member->name }}
                                @if($member->id === auth('admin')->id())<span class="badge text-bg-light border ms-1">You</span>@endif
                            </td>
                            <td><code>{{ $member->username }}</code></td>
                            <td>{{ $member->role?->name ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $member->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $member->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    @adminCan('staff', 'update')
                                        <a href="{{ route('admin.staff.edit', $member) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endadminCan
                                    @adminCan('staff', 'delete')
                                        @if($member->id !== auth('admin')->id())
                                            <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" onsubmit="return confirm('Delete this staff member?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endif
                                    @endadminCan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No staff found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $staff->links() }}</div>
@endsection
