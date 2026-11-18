@extends('admin.layouts.app')

@section('title', $flight->exists ? 'Edit flight' : 'New flight')

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">{{ $flight->exists ? 'Edit flight' : 'New flight' }}</h1>
        <div class="text-muted">
            The seat limit is how many passengers can book this flight.
            @if($flight->exists)
                {{ $flight->bookedSeats() }} seat(s) are already sold, so the limit cannot go below that.
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $flight->exists ? route('admin.flights.update', $flight) : route('admin.flights.store') }}">
                @csrf
                @if($flight->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="from_airport_id">From <span class="text-danger">*</span></label>
                        <select id="from_airport_id" name="from_airport_id" class="form-select @error('from_airport_id') is-invalid @enderror">
                            <option value="">Choose...</option>
                            @foreach($airports as $airport)
                                <option value="{{ $airport->id }}" @selected((string) old('from_airport_id', $flight->from_airport_id) === (string) $airport->id)>{{ $airport->code }} - {{ $airport->name }} ({{ $airport->city->name }})</option>
                            @endforeach
                        </select>
                        @error('from_airport_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="to_airport_id">To <span class="text-danger">*</span></label>
                        <select id="to_airport_id" name="to_airport_id" class="form-select @error('to_airport_id') is-invalid @enderror">
                            <option value="">Choose...</option>
                            @foreach($airports as $airport)
                                <option value="{{ $airport->id }}" @selected((string) old('to_airport_id', $flight->to_airport_id) === (string) $airport->id)>{{ $airport->code }} - {{ $airport->name }} ({{ $airport->city->name }})</option>
                            @endforeach
                        </select>
                        @error('to_airport_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="airline">Airline <span class="text-danger">*</span></label>
                        <input id="airline" type="text" name="airline" value="{{ old('airline', $flight->airline) }}"
                               class="form-control @error('airline') is-invalid @enderror">
                        @error('airline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="flight_number">Flight number <span class="text-danger">*</span></label>
                        <input id="flight_number" type="text" name="flight_number" value="{{ old('flight_number', $flight->flight_number) }}" maxlength="10"
                               class="form-control @error('flight_number') is-invalid @enderror" placeholder="TK123">
                        @error('flight_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="departs_at">Departs <span class="text-danger">*</span></label>
                        <input id="departs_at" type="datetime-local" name="departs_at" value="{{ old('departs_at', $flight->departs_at?->format('Y-m-d\TH:i')) }}"
                               class="form-control @error('departs_at') is-invalid @enderror">
                        @error('departs_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="arrives_at">Arrives <span class="text-danger">*</span></label>
                        <input id="arrives_at" type="datetime-local" name="arrives_at" value="{{ old('arrives_at', $flight->arrives_at?->format('Y-m-d\TH:i')) }}"
                               class="form-control @error('arrives_at') is-invalid @enderror">
                        @error('arrives_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="price">Price for one passenger <span class="text-danger">*</span></label>
                        <input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $flight->price) }}"
                               class="form-control @error('price') is-invalid @enderror">
                        @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="seats_total">Seat limit <span class="text-danger">*</span></label>
                        <input id="seats_total" type="number" min="1" max="1000" name="seats_total" value="{{ old('seats_total', $flight->seats_total) }}"
                               class="form-control @error('seats_total') is-invalid @enderror">
                        @error('seats_total')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ $flight->exists ? route('admin.flights.show', $flight) : route('admin.flights.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
