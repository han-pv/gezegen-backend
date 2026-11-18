@extends('admin.layouts.app')

@section('title', 'Airports')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Airports</h1>
        @adminCan('airports', 'create')
            <a href="{{ route('admin.airports.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New airport</a>
        @endadminCan
    </div>

    <form method="GET" action="{{ route('admin.airports.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name or code">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-dark">Search</button>
            <a href="{{ route('admin.airports.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>City</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($airports as $airport)
                        <tr>
                            <td><span class="badge text-bg-dark">{{ $airport->code }}</span></td>
                            <td>{{ $airport->name }}</td>
                            <td>{{ $airport->city->name }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    @adminCan('airports', 'update')
                                        <a href="{{ route('admin.airports.edit', $airport) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endadminCan
                                    @adminCan('airports', 'delete')
                                        <form method="POST" action="{{ route('admin.airports.destroy', $airport) }}" onsubmit="return confirm('Move this airport to the trash?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endadminCan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No airports found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $airports->links() }}</div>
@endsection
