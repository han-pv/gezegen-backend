@extends('admin.layouts.app')

@section('title', 'Hotel booking '.$booking->code)

@section('content')
    @php
        $statusClass = ['pending' => 'text-bg-warning', 'confirmed' => 'text-bg-success', 'cancelled' => 'text-bg-secondary'];
        $reasons = ['customer' => 'Cancelled by the customer', 'staff' => 'Cancelled by staff', 'payment_timeout' => 'Not paid in time (payment timeout)'];
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 class="h4 mb-0">
            Hotel booking <code>{{ $booking->code }}</code>
            <span class="badge {{ $statusClass[$booking->status] ?? 'text-bg-light' }} ms-1">{{ ucfirst($booking->status) }}</span>
        </h1>
        <div class="d-flex gap-2">
            @adminCan('hotel_bookings', 'update')
                @unless($booking->isCancelled())
                    <form method="POST" action="{{ route('admin.hotel-bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking? The customer gets a full refund.')">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Cancel booking</button>
                    </form>
                @endunless
            @endadminCan
            @adminCan('hotel_bookings', 'delete')
                @if($booking->isDeletable())
                    <form method="POST" action="{{ route('admin.hotel-bookings.destroy', $booking) }}" onsubmit="return confirm('Move this booking to the trash?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-trash3 me-1"></i>Move to trash</button>
                    </form>
                @else
                    <span class="text-muted small align-self-center" title="Cancel it first, or wait until the stay is over">Cannot be deleted while active</span>
                @endif
            @endadminCan
            <a href="{{ route('admin.hotel-bookings.index') }}" class="btn btn-outline-secondary btn-sm">Back to hotel bookings</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Customer and stay</div>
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
                        <dt class="col-sm-4">Main guest</dt>
                        <dd class="col-sm-8">{{ $booking->guest_name }}@if($booking->guest_phone), {{ $booking->guest_phone }}@endif</dd>
                        <dt class="col-sm-4">Hotel</dt>
                        <dd class="col-sm-8">
                            @adminCan('hotels', 'view')
                                <a href="{{ route('admin.rooms.index', $booking->hotel) }}">{{ $booking->hotel->name }}</a>
                            @else
                                {{ $booking->hotel->name }}
                            @endadminCan
                            <span class="text-muted">, {{ $booking->hotel->city->name }}</span>
                        </dd>
                        <dt class="col-sm-4">Room</dt><dd class="col-sm-8">{{ $booking->room->name }} &times; {{ $booking->rooms_count }}</dd>
                        <dt class="col-sm-4">Guests</dt><dd class="col-sm-8">{{ $booking->guests_count }}</dd>
                        <dt class="col-sm-4">Check-in</dt>
                        <dd class="col-sm-8">{{ $booking->check_in->format('Y-m-d') }} <span class="text-muted">from {{ \App\Models\HotelBooking::CHECK_IN_TIME }}</span></dd>
                        <dt class="col-sm-4">Check-out</dt>
                        <dd class="col-sm-8">
                            {{ $booking->check_out->format('Y-m-d') }} <span class="text-muted">until {{ \App\Models\HotelBooking::CHECK_OUT_TIME }}</span>
                            @if($booking->hasEnded())<span class="badge text-bg-secondary">Over</span>@endif
                        </dd>
                        <dt class="col-sm-4">Nights</dt><dd class="col-sm-8">{{ $booking->nights }}</dd>
                        <dt class="col-sm-4">Made</dt><dd class="col-sm-8">{{ $booking->created_at->format('Y-m-d H:i') }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Money (TMT)</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Price per night</dt><dd class="col-sm-7">{{ number_format((float) $booking->price_per_night, 2) }}</dd>
                        <dt class="col-sm-5">Rooms &times; nights</dt><dd class="col-sm-7">{{ $booking->rooms_count }} &times; {{ $booking->nights }}</dd>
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
@endsection
