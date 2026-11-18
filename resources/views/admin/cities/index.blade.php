@extends('admin.layouts.app')

@section('title', 'Cities')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Cities</h1>
        @adminCan('cities', 'create')
            <a href="{{ route('admin.cities.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New city
            </a>
        @endadminCan
    </div>

    <form method="GET" action="{{ route('admin.cities.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-dark">Search</button>
            <a href="{{ route('admin.cities.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cities as $city)
                        <tr>
                            <td>{{ $city->name }}</td>
                            <td><code>{{ $city->slug }}</code></td>
                            <td>{{ $city->country }}</td>
                            <td>
                                <span class="badge {{ $city->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $city->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    @adminCan('cities', 'update')
                                        <a href="{{ route('admin.cities.edit', $city) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endadminCan
                                    @adminCan('cities', 'delete')
                                        <form method="POST" action="{{ route('admin.cities.destroy', $city) }}" onsubmit="return confirm('Delete this city?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endadminCan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No cities found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $cities->links() }}
    </div>
@endsection
