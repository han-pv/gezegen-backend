@extends('admin.layouts.app')

@section('title', 'Bookings')

@section('content')
    @php
        $statusClass = ['pending' => 'text-bg-warning', 'confirmed' => 'text-bg-success', 'cancelled' => 'text-bg-secondary'];
    @endphp

    <div class="mb-3">
        <h1 class="h4 mb-1">Bookings</h1>
        <div class="text-muted">
            Every ticket of every customer. A booking that is not paid within {{ \App\Models\Booking::PAYMENT_TIMEOUT_MINUTES }} minutes is cancelled by itself (reason: payment timeout).
        </div>
    </div>

    <form method="GET" action="{{ route('admin.bookings.index') }}" class="row g-2 mb-3">
        <div class="col-sm-5 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Code, customer name or username">
        </div>
        <div class="col-sm-3 col-md-2">
            <select name="status" class="form-select" aria-label="Status">
                <option value="">All statuses</option>
                @foreach(['pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-dark">Filter</button>
            <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Customer</th>
                        <th>Flight</th>
                        <th>Passengers</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Made</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        <tr>
                            <td><code>{{ $booking->code }}</code></td>
                            <td>{{ $booking->user->name }}</td>
                            <td>
                                {{ $booking->flight->flight_number }}
                                <div class="small text-muted">{{ $booking->flight->fromAirport->code }} &rarr; {{ $booking->flight->toAirport->code }}, {{ $booking->flight->departs_at->format('Y-m-d H:i') }}</div>
                            </td>
                            <td>{{ $booking->passengers_count }}</td>
                            <td>{{ number_format((float) $booking->total_price, 2) }}</td>
                            <td>
                                <span class="badge {{ $statusClass[$booking->status] ?? 'text-bg-light' }}">{{ ucfirst($booking->status) }}</span>
                                @if($booking->cancel_reason === 'payment_timeout')<div class="small text-muted">payment timeout</div>@endif
                                @if($booking->cancel_reason === 'staff')<div class="small text-muted">by staff</div>@endif
                            </td>
                            <td class="small">{{ $booking->created_at->format('Y-m-d H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No bookings found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $bookings->links() }}</div>
@endsection
