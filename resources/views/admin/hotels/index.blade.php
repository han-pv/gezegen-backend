@extends('admin.layouts.app')

@section('title', 'Hotels')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Hotels</h1>
        @adminCan('hotels', 'create')
            <a href="{{ route('admin.hotels.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New hotel
            </a>
        @endadminCan
    </div>

    <form method="GET" action="{{ route('admin.hotels.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-dark">Search</button>
            <a href="{{ route('admin.hotels.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>City</th>
                        <th>Stars</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hotels as $hotel)
                        <tr>
                            <td>{{ $hotel->name }}</td>
                            <td>{{ $hotel->city->name }}</td>
                            <td>{{ $hotel->stars }}</td>
                            <td>{{ number_format($hotel->rating_avg, 2) }} ({{ $hotel->reviews_count }})</td>
                            <td>
                                <span class="badge {{ $hotel->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $hotel->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.rooms.index', $hotel) }}" class="btn btn-sm btn-outline-dark">Rooms ({{ $hotel->rooms_count }})</a>
                                    @adminCan('hotels', 'update')
                                        <a href="{{ route('admin.hotels.edit', $hotel) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endadminCan
                                    @adminCan('hotels', 'delete')
                                        <form method="POST" action="{{ route('admin.hotels.destroy', $hotel) }}" onsubmit="return confirm('Delete this hotel, its photos and its reviews?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endadminCan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No hotels found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $hotels->links() }}
    </div>
@endsection
