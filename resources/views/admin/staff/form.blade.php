@extends('admin.layouts.app')

@section('title', $member->exists ? 'Edit staff member' : 'New staff member')

@section('content')
    @php
        $isSelf = $member->exists && $member->id === auth('admin')->id();

        if (session()->hasOldInput()) {
            $isActive = old('is_active') === '1';
        } else {
            $isActive = $member->exists ? $member->is_active : true;
        }
    @endphp

    <div class="mb-3">
        <h1 class="h4 mb-1">{{ $member->exists ? 'Edit staff member' : 'New staff member' }}</h1>
        @if($isSelf)
            <div class="text-muted">This is you. You cannot change your own role or switch yourself off. Change your password on <a href="{{ route('admin.profile') }}">My profile</a>.</div>
        @endif
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}">
                @csrf
                @if($member->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Name <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name', $member->name) }}"
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="username">Username <span class="text-danger">*</span></label>
                        <input id="username" type="text" name="username" value="{{ old('username', $member->username) }}" autocomplete="off"
                               class="form-control @error('username') is-invalid @enderror">
                        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="role_id">Role <span class="text-danger">*</span></label>
                        <select id="role_id" name="role_id" class="form-select @error('role_id') is-invalid @enderror" @disabled($isSelf)>
                            <option value="">Choose...</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) old('role_id', $member->role_id) === (string) $role->id)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @if($isSelf)<input type="hidden" name="role_id" value="{{ $member->role_id }}">@endif
                        @error('role_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 d-flex align-items-end">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch mb-2">
                            <input id="is_active" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($isActive) @disabled($isSelf)>
                            <label class="form-check-label" for="is_active">Active (a disabled person cannot log in)</label>
                        </div>
                        @if($isSelf)<input type="hidden" name="is_active" value="1">@endif
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="password">Password {!! $member->exists ? '<span class="text-muted">(leave empty to keep it)</span>' : '<span class="text-danger">*</span>' !!}</label>
                        <input id="password" type="password" name="password" autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Repeat the password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
