<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\ReviewImage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    /**
     * GET /api/hotels/{hotel:slug}/reviews   (open, no token)
     * Main reviews (newest first), 10 per page. Each one has its replies.
     */
    public function index(Hotel $hotel)
    {
        $this->abortIfHidden($hotel);

        $reviews = $hotel->reviews()
            ->whereNull('parent_id')
            ->with(['user', 'images', 'replies.user'])
            ->latest()
            ->paginate(10);

        return ReviewResource::collection($reviews);
    }

    /**
     * POST /api/hotels/{hotel:slug}/reviews   (needs a token, multipart/form-data)
     * Write a review: rating, body and up to 5 photos. One review per user per hotel.
     */
    public function store(Request $request, Hotel $hotel)
    {
        $this->abortIfHidden($hotel);

        $request->validate([
            'rating' => 'required|integer|between:1,5',
            'body' => 'required|string|max:2000',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048', // kilobytes
        ]);

        $user = $request->user();

        $alreadyReviewed = $hotel->reviews()->whereNull('parent_id')->where('user_id', $user->id)->exists();

        if ($alreadyReviewed) {
            return response()->json(['message' => 'You already reviewed this hotel. Edit your review instead.'], 422);
        }

        $review = new Review();
        $review->hotel_id = $hotel->id;
        $review->user_id = $user->id;
        $review->rating = $request->integer('rating');
        $review->body = $request->input('body');
        $review->save();

        $this->savePhotos($request, $review);

        $hotel->refreshRating();

        return (new ReviewResource($review->load(['user', 'images'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * POST /api/reviews/{review}/reply   (needs a token)
     * Answer a review. Only one level: you cannot reply to a reply.
     */
    public function reply(Request $request, Review $review)
    {
        $this->abortIfHidden($review->hotel);

        if ($review->isReply()) {
            return response()->json(['message' => 'You cannot reply to a reply.'], 422);
        }

        $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $reply = new Review();
        $reply->hotel_id = $review->hotel_id;
        $reply->user_id = $request->user()->id;
        $reply->parent_id = $review->id;
        $reply->body = $request->input('body'); // rating stays empty
        $reply->save();

        return (new ReviewResource($reply->load('user')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT /api/reviews/{review}   (needs a token, only the author)
     * Change the text, and the rating for a main review.
     */
    public function update(Request $request, Review $review)
    {
        Gate::authorize('update', $review);

        $request->validate([
            'rating' => ($review->isReply() ? 'prohibited' : 'required').'|integer|between:1,5',
            'body' => 'required|string|max:2000',
        ]);

        if (! $review->isReply()) {
            $review->rating = $request->integer('rating');
        }
        $review->body = $request->input('body');
        $review->save();

        $review->hotel->refreshRating();

        return new ReviewResource($review->load(['user', 'images', 'replies.user']));
    }

    /**
     * DELETE /api/reviews/{review}   (needs a token, only the author)
     */
    public function destroy(Review $review)
    {
        Gate::authorize('delete', $review);

        $review->deleteWithFiles();

        return response()->json(['message' => 'Review deleted.']);
    }

    /**
     * A hidden hotel (or a hotel in a hidden city) looks like it does not exist.
     */
    private function abortIfHidden(Hotel $hotel): void
    {
        if (! $hotel->is_active || ! $hotel->city->is_active) {
            abort(404);
        }
    }

    /**
     * Resize each photo to max 1200 px wide, save as WebP in storage/app/public/reviews.
     */
    private function savePhotos(Request $request, Review $review): void
    {
        $files = $request->file('photos', []);

        foreach (array_keys($files) as $index) {
            if (! $files[$index] instanceof UploadedFile) {
                continue;
            }

            $path = $request->image("photos.$index")
                ->scale(width: 1200)
                ->toWebp()
                ->storePublicly('reviews', 'public');

            $image = new ReviewImage();
            $image->review_id = $review->id;
            $image->path = $path;
            $image->save();
        }
    }
}
