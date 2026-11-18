@extends('admin.layouts.app')

@section('title', 'Booking '.$booking->code)

@section('content')
    @php
        $statusClass = ['pending' => 'text-bg-warning', 'confirmed' => 'text-bg-success', 'cancelled' => 'text-bg-secondary'];
        $reasons = ['customer' => 'Cancelled by the customer', 'staff' => 'Cancelled by staff', 'payment_timeout' => 'Not paid in time (payment timeout)'];
        $flight = $booking->flight;
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 class="h4 mb-0">
            Booking <code>{{ $booking->code }}</code>
            <span class="badge {{ $statusClass[$booking->status] ?? 'text-bg-light' }} ms-1">{{ ucfirst($booking->status) }}</span>
        </h1>
        <div class="d-flex gap-2">
            @adminCan('bookings', 'update')
                @unless($booking->isCancelled())
                    <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking? The customer gets a full refund.')">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Cancel booking</button>
                    </form>
                @endunless
            @endadminCan
            @adminCan('bookings', 'delete')
                @if($booking->isDeletable())
                    <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" onsubmit="return confirm('Move this booking to the trash?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-trash3 me-1"></i>Move to trash</button>
                    </form>
                @else
                    <span class="text-muted small align-self-center" title="Cancel it first, or wait until the flight has left">Cannot be deleted while active</span>
                @endif
            @endadminCan
            <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary btn-sm">Back to bookings</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Customer and flight</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Customer</dt>
                        <dd class="col-sm-8">
                            @adminCan('users', 'view')
                                <a href="{{ route('admin.users.show', $booking->user) }}">{{ $booking->user->name }}</a>
                            @else
                                {{ $booking->user->name }}
                            @endadminCan
                            <span class="text-muted">({{ $booking->user->username }})</span>
                        </dd>
                        <dt class="col-sm-4">Flight</dt>
                        <dd class="col-sm-8">
                            @adminCan('flights', 'view')
                                <a href="{{ route('admin.flights.show', $flight) }}">{{ $flight->flight_number }}</a>
                            @else
                                {{ $flight->flight_number }}
                            @endadminCan
                            , {{ $flight->airline }}
                            @if($flight->trashed())<span class="badge text-bg-danger">In trash</span>@endif
                        </dd>
                        <dt class="col-sm-4">Route</dt><dd class="col-sm-8">{{ $flight->fromAirport->city->name }} ({{ $flight->fromAirport->code }}) &rarr; {{ $flight->toAirport->city->name }} ({{ $flight->toAirport->code }})</dd>
                        <dt class="col-sm-4">Departs</dt>
                        <dd class="col-sm-8">
                            {{ $flight->departs_at->format('Y-m-d H:i') }}
                            @if($flight->hasDeparted())<span class="badge text-bg-secondary">Left</span>@endif
                        </dd>
                        <dt class="col-sm-4">Made</dt><dd class="col-sm-8">{{ $booking->created_at->format('Y-m-d H:i') }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Money</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Price per passenger</dt><dd class="col-sm-7">{{ number_format((float) $booking->price_per_passenger, 2) }}</dd>
                        <dt class="col-sm-5">Passengers</dt><dd class="col-sm-7">{{ $booking->passengers_count }}</dd>
                        <dt class="col-sm-5">Total</dt><dd class="col-sm-7"><strong>{{ number_format((float) $booking->total_price, 2) }}</strong></dd>

                        @if($booking->isPending())
                            <dt class="col-sm-5">Pay before</dt><dd class="col-sm-7">{{ $booking->expires_at?->format('Y-m-d H:i:s') }}</dd>
                        @endif
                        @if($booking->paid_at)
                            <dt class="col-sm-5">Paid at</dt><dd class="col-sm-7">{{ $booking->paid_at->format('Y-m-d H:i') }}</dd>
                        @endif
                        @if($booking->isCancelled())
                            <dt class="col-sm-5">Cancelled at</dt><dd class="col-sm-7">{{ $booking->cancelled_at?->format('Y-m-d H:i') }}</dd>
                            <dt class="col-sm-5">Reason</dt>
                            <dd class="col-sm-7">
                                {{ $reasons[$booking->cancel_reason] ?? $booking->cancel_reason }}
                                @if($booking->cancelledBy) <span class="text-muted">({{ $booking->cancelledBy->name }})</span>@endif
                            </dd>
                            @if($booking->refund_status)
                                <dt class="col-sm-5">Company keeps</dt><dd class="col-sm-7">{{ number_format((float) $booking->cancellation_fee, 2) }}</dd>
                                <dt class="col-sm-5">Refund</dt><dd class="col-sm-7">{{ number_format((float) $booking->refund_amount, 2) }} <span class="badge text-bg-success">{{ $booking->refund_status }}</span></dd>
                            @else
                                <dt class="col-sm-5">Refund</dt><dd class="col-sm-7 text-muted">Nothing was paid, so nothing to refund.</dd>
                            @endif
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <h2 class="h5 mb-3">Passengers</h2>
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Name</th><th>Passport number</th><th>Birth date</th></tr>
                </thead>
                <tbody>
                    @foreach($booking->passengers as $passenger)
                        <tr>
                            <td>{{ $passenger->full_name }}</td>
                            <td><code>{{ $passenger->passport_number }}</code></td>
                            <td>{{ $passenger->birth_date->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
