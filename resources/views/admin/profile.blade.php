@extends('admin.layouts.app')

@section('title', 'My profile')

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">My profile</h1>
        <div class="text-muted">The admin account you are logged in with.</div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Name</dt><dd class="col-sm-8">{{ $admin->name }}</dd>
                        <dt class="col-sm-4">Username</dt><dd class="col-sm-8"><code>{{ $admin->username }}</code></dd>
                        <dt class="col-sm-4">Created</dt><dd class="col-sm-8">{{ $admin->created_at?->format('Y-m-d') }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Change password</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.profile.password') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label" for="current_password">Current password</label>
                            <input id="current_password" type="password" name="current_password" autocomplete="current-password"
                                   class="form-control @error('current_password') is-invalid @enderror">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">New password (min 8 characters)</label>
                            <input id="password" type="password" name="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password_confirmation">Repeat the new password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
                        </div>

                        <button type="submit" class="btn btn-primary">Change password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
