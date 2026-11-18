@extends('admin.layouts.app')

@section('title', 'Flights')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Flights</h1>
        @adminCan('flights', 'create')
            <a href="{{ route('admin.flights.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New flight</a>
        @endadminCan
    </div>

    <form method="GET" action="{{ route('admin.flights.index') }}" class="row g-2 mb-3">
        <div class="col-sm-5 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Airline or flight number">
        </div>
        <div class="col-sm-3 col-md-2">
            <select name="when" class="form-select" aria-label="When">
                <option value="upcoming" @selected($when === 'upcoming')>Upcoming</option>
                <option value="past" @selected($when === 'past')>Already left</option>
                <option value="all" @selected($when === 'all')>All</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-dark">Filter</button>
            <a href="{{ route('admin.flights.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Flight</th>
                        <th>Route</th>
                        <th>Departs</th>
                        <th>Price</th>
                        <th>Seats (sold / limit)</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($flights as $flight)
                        <tr>
                            <td>
                                <strong>{{ $flight->flight_number }}</strong>
                                <div class="small text-muted">{{ $flight->airline }}</div>
                            </td>
                            <td>{{ $flight->fromAirport->code }} &rarr; {{ $flight->toAirport->code }}</td>
                            <td>
                                {{ $flight->departs_at->format('Y-m-d H:i') }}
                                @if($flight->hasDeparted())<span class="badge text-bg-secondary ms-1">Left</span>@endif
                            </td>
                            <td>{{ number_format((float) $flight->price, 2) }}</td>
                            <td>
                                {{ $flight->bookedSeats() }} / {{ $flight->seats_total }}
                                @if($flight->seats_left === 0)<span class="badge text-bg-danger ms-1">Full</span>@endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.flights.show', $flight) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                                    @adminCan('flights', 'update')
                                        <a href="{{ route('admin.flights.edit', $flight) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endadminCan
                                    @adminCan('flights', 'delete')
                                        <form method="POST" action="{{ route('admin.flights.destroy', $flight) }}" onsubmit="return confirm('Move this flight to the trash?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endadminCan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No flights found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $flights->links() }}</div>
@endsection
