@extends('admin.layouts.app')

@section('title', 'Trash')

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">Trash</h1>
        <div class="text-muted">
            @if($seeAll)
                You are a Super Admin: you see everything that was deleted.
            @else
                You see what <strong>you</strong> deleted. Restore it, or delete it for good.
            @endif
            Deleted records are hidden from customers until they are restored.
        </div>
    </div>

    @foreach($sections as $key => $section)
        <h2 class="h5 mt-4 mb-2">{{ $section['title'] }} <span class="badge text-bg-light border">{{ $section['items']->count() }}</span></h2>

        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Record</th>
                            <th>Deleted</th>
                            @if($seeAll)<th>By</th>@endif
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($section['items'] as $item)
                            <tr>
                                <td>
                                    @if($key === 'bookings')
                                        <code>{{ $item->code }}</code>
                                        <span class="text-muted">{{ $item->user->name }}, {{ $item->flight->flight_number }} ({{ $item->flight->fromAirport->code }} &rarr; {{ $item->flight->toAirport->code }})</span>
                                        <span class="badge text-bg-secondary">{{ ucfirst($item->status) }}</span>
                                    @elseif($key === 'hotel_bookings')
                                        <code>{{ $item->code }}</code>
                                        <span class="text-muted">{{ $item->user->name }}, {{ $item->hotel->name }} ({{ $item->room->name }}), {{ $item->check_in->format('Y-m-d') }} &rarr; {{ $item->check_out->format('Y-m-d') }}</span>
                                        <span class="badge text-bg-secondary">{{ ucfirst($item->status) }}</span>
                                    @elseif($key === 'flights')
                                        <strong>{{ $item->flight_number }}</strong>
                                        <span class="text-muted">{{ $item->fromAirport->code }} &rarr; {{ $item->toAirport->code }}, {{ $item->departs_at->format('Y-m-d H:i') }}</span>
                                    @else
                                        <span class="badge text-bg-dark">{{ $item->code }}</span> {{ $item->name }}
                                        <span class="text-muted">({{ $item->city->name }})</span>
                                    @endif
                                </td>
                                <td class="small">{{ $item->deleted_at->format('Y-m-d H:i') }}</td>
                                @if($seeAll)<td class="small">{{ $item->deleter?->name ?? '-' }}</td>@endif
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <form method="POST" action="{{ route('admin.trash.restore', [$key, $item->id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.trash.force-delete', [$key, $item->id]) }}" onsubmit="return confirm('Delete this for good? This cannot be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete for good</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $seeAll ? 4 : 3 }}" class="text-center text-muted py-4">Nothing here.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
@endsection
