@extends('admin.layouts.app')

{{-- One form for both "new" and "edit". $city->exists is false for a new City(). --}}
@section('title', $city->exists ? 'Edit city' : 'New city')

@section('content')
    @php
        // Checkbox: after a failed submit use the old value, otherwise the city's value (new city = active).
        if (session()->hasOldInput()) {
            $isActive = old('is_active') === '1';
        } else {
            $isActive = $city->exists ? $city->is_active : true;
        }
    @endphp

    <div class="mb-3">
        <h1 class="h4 mb-1">{{ $city->exists ? 'Edit city' : 'New city' }}</h1>
        <div class="text-muted">The slug is made from the name automatically.</div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $city->exists ? route('admin.cities.update', $city) : route('admin.cities.store') }}">
                @csrf
                @if($city->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Name <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name', $city->name) }}"
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="country">Country <span class="text-danger">*</span></label>
                        <input id="country" type="text" name="country" value="{{ old('country', $city->country) }}"
                               class="form-control @error('country') is-invalid @enderror">
                        @error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="description">Description</label>
                        <textarea id="description" name="description" rows="4"
                                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $city->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="latitude">Latitude</label>
                        <input id="latitude" type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $city->latitude) }}"
                               class="form-control @error('latitude') is-invalid @enderror" placeholder="41.0082376">
                        @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="longitude">Longitude</label>
                        <input id="longitude" type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $city->longitude) }}"
                               class="form-control @error('longitude') is-invalid @enderror" placeholder="28.9783589">
                        @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        {{-- The hidden input sends "0" when the box is not checked --}}
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch">
                            <input id="is_active" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($isActive)>
                            <label class="form-check-label" for="is_active">Active (visible in the API)</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.cities.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
