@extends('admin.layouts.app')

@section('title', $airport->exists ? 'Edit airport' : 'New airport')

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">{{ $airport->exists ? 'Edit airport' : 'New airport' }}</h1>
        <div class="text-muted">The code is the 3-letter airport code, for example IST, CDG, ASB.</div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $airport->exists ? route('admin.airports.update', $airport) : route('admin.airports.store') }}">
                @csrf
                @if($airport->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Name <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name', $airport->name) }}"
                               class="form-control @error('name') is-invalid @enderror" placeholder="Istanbul Airport">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="code">Code <span class="text-danger">*</span></label>
                        <input id="code" type="text" name="code" value="{{ old('code', $airport->code) }}" maxlength="3" style="text-transform: uppercase;"
                               class="form-control @error('code') is-invalid @enderror" placeholder="IST">
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="city_id">City <span class="text-danger">*</span></label>
                        <select id="city_id" name="city_id" class="form-select @error('city_id') is-invalid @enderror">
                            <option value="">Choose...</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" @selected((string) old('city_id', $airport->city_id) === (string) $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </select>
                        @error('city_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.airports.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
