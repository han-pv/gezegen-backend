{{-- One review or reply. $item = the Review, $main = true for the big card on top. --}}
<div class="card mb-3 {{ $main ? '' : 'ms-4' }}">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                @if($item->user->avatar)
                    <img src="{{ Storage::disk('public')->url($item->user->avatar) }}" alt="Avatar" class="rounded-circle" width="36" height="36" style="object-fit: cover;">
                @else
                    <i class="bi bi-person-circle fs-3 text-muted"></i>
                @endif
                <div>
                    @adminCan('users', 'view')
                        <a href="{{ route('admin.users.show', $item->user) }}" class="fw-semibold text-decoration-none">{{ $item->user->name }}</a>
                    @else
                        <span class="fw-semibold">{{ $item->user->name }}</span>
                    @endadminCan
                    <div class="small text-muted">{{ $item->created_at->format('Y-m-d H:i') }}</div>
                </div>
            </div>
            <div class="text-end">
                @if($main)
                    <div><strong>{{ $item->hotel->name }}</strong></div>
                @endif
                @unless($item->isReply())
                    <span class="text-warning">{{ str_repeat('★', $item->rating) }}</span><span class="text-muted">{{ str_repeat('★', 5 - $item->rating) }}</span>
                @endunless
            </div>
        </div>

        <p class="mb-2" style="white-space: pre-line;">{{ $item->body }}</p>

        @if($item->images->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($item->images as $image)
                    <a href="{{ Storage::disk('public')->url($image->path) }}" target="_blank">
                        <img src="{{ Storage::disk('public')->url($image->path) }}" alt="Review photo" class="img-thumbnail" style="height: 140px;">
                    </a>
                @endforeach
            </div>
        @endif

        @adminCan('reviews', 'delete')
            <form method="POST" action="{{ route('admin.reviews.destroy', $item) }}" onsubmit="return confirm('Delete this {{ $item->isReply() ? 'reply' : 'review with its replies and photos' }}?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
        @endadminCan
    </div>
</div>
