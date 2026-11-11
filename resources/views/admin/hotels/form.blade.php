@extends('admin.layouts.app')

{{-- One form for both "new" and "edit". $hotel->exists is false for a new Hotel(). --}}
@section('title', $hotel->exists ? 'Edit hotel' : 'New hotel')

@section('content')
    @php
        if (session()->hasOldInput()) {
            $isActive = old('is_active') === '1';
        } else {
            $isActive = $hotel->exists ? $hotel->is_active : true;
        }
    @endphp

    <div class="mb-3">
        <h1 class="h4 mb-1">{{ $hotel->exists ? 'Edit hotel' : 'New hotel' }}</h1>
        <div class="text-muted">The slug is made from the name automatically.</div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data"
                  action="{{ $hotel->exists ? route('admin.hotels.update', $hotel) : route('admin.hotels.store') }}">
                @csrf
                @if($hotel->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Name <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name', $hotel->name) }}"
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="city_id">City <span class="text-danger">*</span></label>
                        <select id="city_id" name="city_id" class="form-select @error('city_id') is-invalid @enderror">
                            <option value="">Choose...</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" @selected((string) old('city_id', $hotel->city_id) === (string) $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </select>
                        @error('city_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="stars">Stars <span class="text-danger">*</span></label>
                        <select id="stars" name="stars" class="form-select @error('stars') is-invalid @enderror">
                            @foreach(range(1, 5) as $star)
                                <option value="{{ $star }}" @selected((int) old('stars', $hotel->stars ?? 3) === $star)>{{ $star }}</option>
                            @endforeach
                        </select>
                        @error('stars')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="description">Description</label>
                        <textarea id="description" name="description" rows="4"
                                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $hotel->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="address">Address</label>
                        <input id="address" type="text" name="address" value="{{ old('address', $hotel->address) }}"
                               class="form-control @error('address') is-invalid @enderror">
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="phone">Phone</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $hotel->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $hotel->email) }}"
                               class="form-control @error('email') is-invalid @enderror">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="latitude">Latitude</label>
                        <input id="latitude" type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $hotel->latitude) }}"
                               class="form-control @error('latitude') is-invalid @enderror">
                        @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="longitude">Longitude</label>
                        <input id="longitude" type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $hotel->longitude) }}"
                               class="form-control @error('longitude') is-invalid @enderror">
                        @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="cover">Cover image (jpg, png, webp, max 4 MB)</label>
                        @if($hotel->cover_image)
                            <div class="mb-2">
                                <img src="{{ Storage::disk('public')->url($hotel->cover_image) }}" alt="Cover" class="img-thumbnail" style="max-height: 120px;">
                            </div>
                        @endif
                        <input id="cover" type="file" name="cover" accept="image/*"
                               class="form-control @error('cover') is-invalid @enderror">
                        @error('cover')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="images">Add gallery photos (up to 20)</label>
                        <input id="images" type="file" name="images[]" accept="image/*" multiple
                               class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror">
                        @error('images')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @error('images.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @if($hotel->exists && $hotel->images->isNotEmpty())
                        <div class="col-12">
                            <label class="form-label">Gallery (lower number = shown first)</label>
                            <div class="row g-3">
                                @foreach($hotel->images as $image)
                                    <div class="col-6 col-md-3 col-lg-2">
                                        <div class="card h-100">
                                            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="Gallery photo" class="card-img-top">
                                            <div class="card-body p-2">
                                                <input type="number" min="0" name="sort[{{ $image->id }}]" value="{{ $image->sort_order }}"
                                                       class="form-control form-control-sm mb-2" aria-label="Sort order">
                                                <div class="form-check">
                                                    <input id="del{{ $image->id }}" class="form-check-input" type="checkbox" name="delete_images[]" value="{{ $image->id }}">
                                                    <label class="form-check-label small" for="del{{ $image->id }}">Delete</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="col-12">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch">
                            <input id="is_active" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($isActive)>
                            <label class="form-check-label" for="is_active">Active (visible in the API)</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.hotels.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
