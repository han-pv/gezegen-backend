@extends('admin.layouts.app')

{{-- One form for both "new" and "edit". $room->exists is false for a new Room(). --}}
@section('title', $room->exists ? 'Edit room' : 'New room')

@section('content')
    @php
        if (session()->hasOldInput()) {
            $isActive = old('is_active') === '1';
        } else {
            $isActive = $room->exists ? $room->is_active : true;
        }
    @endphp

    <div class="mb-3">
        <h1 class="h4 mb-1">{{ $room->exists ? 'Edit room' : 'New room' }} <span class="text-muted">· {{ $hotel->name }}</span></h1>
        <div class="text-muted">A new price is used only for new bookings. Existing bookings keep their price.</div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data"
                  action="{{ $room->exists ? route('admin.rooms.update', [$hotel, $room]) : route('admin.rooms.store', $hotel) }}">
                @csrf
                @if($room->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Name <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name', $room->name) }}" placeholder="Double room"
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="beds">Beds</label>
                        <input id="beds" type="text" name="beds" value="{{ old('beds', $room->beds) }}" placeholder="1 double bed"
                               class="form-control @error('beds') is-invalid @enderror">
                        @error('beds')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="description">Description</label>
                        <textarea id="description" name="description" rows="3"
                                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $room->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="price_per_night">Price per night (TMT) <span class="text-danger">*</span></label>
                        <input id="price_per_night" type="number" step="0.01" min="1" name="price_per_night" value="{{ old('price_per_night', $room->price_per_night) }}"
                               class="form-control @error('price_per_night') is-invalid @enderror">
                        @error('price_per_night')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="max_guests">Guests per room <span class="text-danger">*</span></label>
                        <input id="max_guests" type="number" min="1" max="20" name="max_guests" value="{{ old('max_guests', $room->max_guests ?? 2) }}"
                               class="form-control @error('max_guests') is-invalid @enderror">
                        @error('max_guests')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="quantity">How many rooms <span class="text-danger">*</span></label>
                        <input id="quantity" type="number" min="1" max="1000" name="quantity" value="{{ old('quantity', $room->quantity ?? 1) }}"
                               class="form-control @error('quantity') is-invalid @enderror">
                        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="size_m2">Size (m²)</label>
                        <input id="size_m2" type="number" min="1" max="2000" name="size_m2" value="{{ old('size_m2', $room->size_m2) }}"
                               class="form-control @error('size_m2') is-invalid @enderror">
                        @error('size_m2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="image">Photo (jpg, png, webp, max 4 MB)</label>
                        @if($room->imageUrl())
                            <div class="mb-2"><img src="{{ $room->imageUrl() }}" alt="Room" class="img-thumbnail" style="max-height: 120px;"></div>
                        @endif
                        <input id="image" type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch">
                            <input id="is_active" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($isActive)>
                            <label class="form-check-label" for="is_active">Active (can be booked)</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.rooms.index', $hotel) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
