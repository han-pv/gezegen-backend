@extends('admin.layouts.app')

@section('title', 'Reviews')

@section('content')
    <div class="mb-3">
        <h1 class="h4 mb-1">Reviews</h1>
        <div class="text-muted">The admin can only delete. Deleting a review also deletes its replies and photos.</div>
    </div>

    <form method="GET" action="{{ route('admin.reviews.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search in the text">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-dark">Search</button>
            <a href="{{ route('admin.reviews.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Hotel</th>
                        <th>User</th>
                        <th>Type</th>
                        <th>Rating</th>
                        <th>Text</th>
                        <th>Photos</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reviews as $review)
                        <tr>
                            <td>{{ $review->hotel->name }}</td>
                            <td>
                                @adminCan('users', 'view')
                                    <a href="{{ route('admin.users.show', $review->user) }}" class="text-decoration-none">{{ $review->user->name }}</a>
                                @else
                                    {{ $review->user->name }}
                                @endadminCan
                            </td>
                            <td>
                                <span class="badge {{ $review->isReply() ? 'text-bg-info' : 'text-bg-primary' }}">
                                    {{ $review->isReply() ? 'Reply' : 'Review' }}
                                </span>
                            </td>
                            <td>{{ $review->rating ?? '-' }}</td>
                            <td style="max-width: 320px;">{{ \Illuminate\Support\Str::limit($review->body, 120) }}</td>
                            <td>{{ $review->images_count }}</td>
                            <td>{{ $review->created_at->format('Y-m-d H:i') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.reviews.show', $review) }}" class="btn btn-sm btn-outline-primary">Open</a> {{-- the whole page needs reviews.view --}}
                                    @adminCan('reviews', 'delete')
                                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endadminCan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No reviews yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $reviews->links() }}
    </div>
@endsection
