@extends('admin.layouts.app')

@section('title', 'Hotel bookings')

@section('content')
    @php
        $statusClass = ['pending' => 'text-bg-warning', 'confirmed' => 'text-bg-success', 'cancelled' => 'text-bg-secondary'];
    @endphp

    <div class="mb-3">
        <h1 class="h4 mb-1">Hotel bookings</h1>
        <div class="text-muted">
            Every room booking of every customer. A booking that is not paid within {{ \App\Models\HotelBooking::PAYMENT_TIMEOUT_MINUTES }} minutes is cancelled by itself (reason: payment timeout).
        </div>
    </div>

    <form method="GET" action="{{ route('admin.hotel-bookings.index') }}" class="row g-2 mb-3">
        <div class="col-sm-5 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Code, guest, customer or hotel">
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
            <a href="{{ route('admin.hotel-bookings.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Customer / guest</th>
                        <th>Hotel and room</th>
                        <th>Stay</th>
                        <th>Rooms</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        <tr>
                            <td><code>{{ $booking->code }}</code></td>
                            <td>
                                {{ $booking->user->name }}
                                @if($booking->guest_name !== $booking->user->name)<div class="small text-muted">guest: {{ $booking->guest_name }}</div>@endif
                            </td>
                            <td>
                                {{ $booking->hotel->name }}
                                <div class="small text-muted">{{ $booking->room->name }}</div>
                            </td>
                            <td class="small">
                                {{ $booking->check_in->format('Y-m-d') }} &rarr; {{ $booking->check_out->format('Y-m-d') }}
                                <div class="text-muted">{{ $booking->nights }} night(s)</div>
                            </td>
                            <td>{{ $booking->rooms_count }}</td>
                            <td>{{ number_format((float) $booking->total_price, 2) }}</td>
                            <td>
                                <span class="badge {{ $statusClass[$booking->status] ?? 'text-bg-light' }}">{{ ucfirst($booking->status) }}</span>
                                @if($booking->cancel_reason === 'payment_timeout')<div class="small text-muted">payment timeout</div>@endif
                                @if($booking->cancel_reason === 'staff')<div class="small text-muted">by staff</div>@endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.hotel-bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No hotel bookings found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $bookings->links() }}</div>
@endsection
