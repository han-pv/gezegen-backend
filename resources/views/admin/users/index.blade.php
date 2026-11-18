@extends('admin.layouts.app')

@section('title', 'Users')

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">Users</h1>
        <div class="text-muted">Tourists who registered through the API. Deleting a user also deletes the avatar, reviews and photos.</div>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search name, username or phone">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-dark">Search</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 56px;"></th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Phone</th>
                        <th>Reviews</th>
                        <th>Registered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                @if($user->avatar)
                                    <img src="{{ Storage::disk('public')->url($user->avatar) }}" alt="Avatar" class="rounded-circle" width="40" height="40" style="object-fit: cover;">
                                @else
                                    <i class="bi bi-person-circle fs-3 text-muted"></i>
                                @endif
                            </td>
                            <td>{{ $user->name }}</td>
                            <td><code>{{ $user->username }}</code></td>
                            <td>{{ $user->phone ?? '-' }}</td>
                            <td>{{ $user->reviews_count }}</td>
                            <td>{{ $user->created_at?->format('Y-m-d') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-primary">Profile</a>
                                    @adminCan('users', 'delete')
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this user with all reviews and photos?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endadminCan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $users->links() }}
    </div>
@endsection
