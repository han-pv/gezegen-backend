@extends('admin.layouts.app')

@section('title', 'Review')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">{{ $review->isReply() ? 'Reply' : 'Review' }}</h1>
        <a href="{{ route('admin.reviews.index') }}" class="btn btn-outline-secondary btn-sm">Back to reviews</a>
    </div>

    @if($review->isReply())
        <div class="alert alert-info">
            This is a reply to a review by <strong>{{ $review->parent->user->name }}</strong>.
            <a href="{{ route('admin.reviews.show', $review->parent) }}">Open the main review</a>
        </div>
    @endif

    {{-- The review itself --}}
    @include('admin.reviews._card', ['item' => $review, 'main' => true])

    @unless($review->isReply())
        <h2 class="h5 mt-4 mb-3">Replies ({{ $review->replies->count() }})</h2>

        @forelse($review->replies as $reply)
            @include('admin.reviews._card', ['item' => $reply, 'main' => false])
        @empty
            <div class="text-muted">No replies.</div>
        @endforelse
    @endunless
@endsection
