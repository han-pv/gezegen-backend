@extends('admin.layouts.app')

@section('title', 'Flight '.$flight->flight_number)

@section('content')
    @php
        $statusClass = ['pending' => 'text-bg-warning', 'confirmed' => 'text-bg-success', 'cancelled' => 'text-bg-secondary'];
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 class="h4 mb-0">
            {{ $flight->flight_number }}: {{ $flight->fromAirport->code }} &rarr; {{ $flight->toAirport->code }}
            @if($flight->hasDeparted())<span class="badge text-bg-secondary ms-1">Left</span>@endif
        </h1>
        <div class="d-flex gap-2">
            @adminCan('flights', 'update')
                <a href="{{ route('admin.flights.edit', $flight) }}" class="btn btn-outline-primary btn-sm">Edit</a>
            @endadminCan
            <a href="{{ route('admin.flights.index') }}" class="btn btn-outline-secondary btn-sm">Back to flights</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Airline</dt><dd class="col-sm-8">{{ $flight->airline }}</dd>
                        <dt class="col-sm-4">From</dt><dd class="col-sm-8">{{ $flight->fromAirport->name }} ({{ $flight->fromAirport->code }}), {{ $flight->fromAirport->city->name }}</dd>
                        <dt class="col-sm-4">To</dt><dd class="col-sm-8">{{ $flight->toAirport->name }} ({{ $flight->toAirport->code }}), {{ $flight->toAirport->city->name }}</dd>
                        <dt class="col-sm-4">Departs</dt><dd class="col-sm-8">{{ $flight->departs_at->format('Y-m-d H:i') }}</dd>
                        <dt class="col-sm-4">Arrives</dt><dd class="col-sm-8">{{ $flight->arrives_at->format('Y-m-d H:i') }} <span class="text-muted">({{ intdiv($flight->durationMinutes(), 60) }}h {{ $flight->durationMinutes() % 60 }}m)</span></dd>
                        <dt class="col-sm-4">Price</dt><dd class="col-sm-8">{{ number_format((float) $flight->price, 2) }} per passenger</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6">Seats</h2>
                    <div class="row text-center">
                        <div class="col"><div class="fs-3">{{ $flight->seats_total }}</div><div class="text-muted small">Limit</div></div>
                        <div class="col"><div class="fs-3">{{ $flight->bookedSeats() }}</div><div class="text-muted small">Sold or held</div></div>
                        <div class="col"><div class="fs-3 {{ $flight->seats_left === 0 ? 'text-danger' : '' }}">{{ $flight->seats_left }}</div><div class="text-muted small">Left</div></div>
                    </div>
                    @php $percent = $flight->seats_total > 0 ? round($flight->bookedSeats() / $flight->seats_total * 100) : 0; @endphp
                    <div class="progress mt-3" role="progressbar" aria-label="Seats sold" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $percent }}%">{{ $percent }}%</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <h2 class="h5 mb-3">Bookings of this flight ({{ $bookings->count() }})</h2>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Customer</th>
                        <th>Passengers</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        <tr>
                            <td><code>{{ $booking->code }}</code></td>
                            <td>{{ $booking->user->name }}</td>
                            <td>
                                @foreach($booking->passengers as $passenger)
                                    <div class="small">{{ $passenger->full_name }}</div>
                                @endforeach
                            </td>
                            <td><span class="badge {{ $statusClass[$booking->status] ?? 'text-bg-light' }}">{{ ucfirst($booking->status) }}</span></td>
                            <td>{{ number_format((float) $booking->total_price, 2) }}</td>
                            <td class="text-end">
                                @adminCan('bookings', 'view')
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Open</a>
                                @endadminCan
                                @adminCan('bookings', 'update')
                                    @unless($booking->isCancelled())
                                        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="d-inline" onsubmit="return confirm('Cancel this booking? The customer gets a full refund.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                        </form>
                                    @endunless
                                @endadminCan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No bookings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
