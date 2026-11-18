@extends('admin.layouts.app')

@section('title', $user->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">User profile</h1>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Back to users</a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-4 align-items-center">
                <div class="col-auto">
                    @if($user->avatar)
                        <img src="{{ Storage::disk('public')->url($user->avatar) }}" alt="Avatar" class="rounded-circle" width="120" height="120" style="object-fit: cover;">
                    @else
                        <i class="bi bi-person-circle text-muted" style="font-size: 120px; line-height: 1;"></i>
                    @endif
                </div>
                <div class="col">
                    <h2 class="h5">{{ $user->name }}</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Username</dt><dd class="col-sm-9"><code>{{ $user->username }}</code></dd>
                        <dt class="col-sm-3">Phone</dt><dd class="col-sm-9">{{ $user->phone ?? '-' }}</dd>
                        <dt class="col-sm-3">Registered</dt><dd class="col-sm-9">{{ $user->created_at?->format('Y-m-d H:i') }}</dd>
                        <dt class="col-sm-3">Active logins</dt><dd class="col-sm-9">{{ $tokensCount }} <span class="text-muted">(API tokens, one per device)</span></dd>
                        <dt class="col-sm-3">Reviews and replies</dt><dd class="col-sm-9">{{ $reviews->count() }}</dd>
                    </dl>
                </div>
                @adminCan('users', 'delete')
                    <div class="col-md-auto">
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this user with all reviews and photos?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete user</button>
                        </form>
                    </div>
                @endadminCan
            </div>
        </div>
    </div>

    <h2 class="h5 mb-3">Written by this user</h2>

    @forelse($reviews as $review)
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                    <div>
                        <span class="badge {{ $review->isReply() ? 'text-bg-info' : 'text-bg-primary' }}">{{ $review->isReply() ? 'Reply' : 'Review' }}</span>
                        <strong class="ms-1">{{ $review->hotel->name }}</strong>
                        @unless($review->isReply())
                            <span class="ms-2 text-warning">{{ str_repeat('★', $review->rating) }}</span><span class="text-muted">{{ str_repeat('★', 5 - $review->rating) }}</span>
                        @endunless
                    </div>
                    <div class="text-muted small">{{ $review->created_at->format('Y-m-d H:i') }}</div>
                </div>

                @if($review->isReply())
                    <div class="small text-muted mb-1">In reply to {{ $review->parent->user->name }}</div>
                @endif

                <p class="mb-2" style="white-space: pre-line;">{{ $review->body }}</p>

                @if($review->images->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        @foreach($review->images as $image)
                            <a href="{{ Storage::disk('public')->url($image->path) }}" target="_blank">
                                <img src="{{ Storage::disk('public')->url($image->path) }}" alt="Review photo" class="img-thumbnail" style="height: 90px;">
                            </a>
                        @endforeach
                    </div>
                @endif

                @adminCan('reviews', 'view')
                    <a href="{{ route('admin.reviews.show', $review) }}" class="btn btn-sm btn-outline-primary">Open</a>
                @endadminCan
            </div>
        </div>
    @empty
        <div class="text-muted">This user has not written anything.</div>
    @endforelse
@endsection
