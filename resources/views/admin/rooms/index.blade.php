@extends('admin.layouts.app')

@section('title', 'Rooms of '.$hotel->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h1 class="h4 mb-1">Rooms: {{ $hotel->name }}</h1>
            <div class="text-muted">
                Each row is a room TYPE. "Rooms" = how many of them the hotel has. Free rooms for a date are calculated from the bookings.
            </div>
        </div>
        <div class="d-flex gap-2">
            @adminCan('hotels', 'update')
                <a href="{{ route('admin.rooms.create', $hotel) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New room</a>
            @endadminCan
            <a href="{{ route('admin.hotels.index') }}" class="btn btn-outline-secondary">Back to hotels</a>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 90px;">Photo</th>
                        <th>Name</th>
                        <th>Guests</th>
                        <th>Price / night</th>
                        <th>Rooms</th>
                        <th>Active bookings</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rooms as $room)
                        <tr>
                            <td>
                                @if($room->imageUrl())
                                    <img src="{{ $room->imageUrl() }}" alt="" class="rounded" style="width: 72px; height: 48px; object-fit: cover;">
                                @else
                                    <span class="text-muted small">none</span>
                                @endif
                            </td>
                            <td>
                                {{ $room->name }}
                                @if($room->beds)<div class="small text-muted">{{ $room->beds }}{{ $room->size_m2 ? ', '.$room->size_m2.' m²' : '' }}</div>@endif
                            </td>
                            <td>{{ $room->max_guests }}</td>
                            <td>{{ number_format((float) $room->price_per_night, 2) }} TMT</td>
                            <td>{{ $room->quantity }}</td>
                            <td>{{ $room->active_bookings_count }}</td>
                            <td>
                                <span class="badge {{ $room->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $room->is_active ? 'Active' : 'Hidden' }}</span>
                            </td>
                            <td class="text-end">
                                @adminCan('hotels', 'update')
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('admin.rooms.edit', [$hotel, $room]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" action="{{ route('admin.rooms.destroy', [$hotel, $room]) }}" onsubmit="return confirm('Delete this room?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                @endadminCan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No rooms yet. Customers cannot book this hotel until it has at least one active room.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
