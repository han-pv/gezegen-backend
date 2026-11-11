<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * GET /admin/reviews
     * All reviews and replies, newest first. Optional search in the text.
     * The admin can only delete (no approval flow).
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = Review::query()->with(['user', 'hotel'])->withCount('images')->latest();

        if ($search) {
            $query->where('body', 'like', '%'.$search.'%');
        }

        return view('admin.reviews.index', [
            'reviews' => $query->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    /**
     * DELETE /admin/reviews/{review}
     * Removes the replies and photo files too, then updates the hotel rating.
     */
    public function destroy(Review $review)
    {
        $review->deleteWithFiles();

        return redirect()->route('admin.reviews.index')->with('success', 'Review deleted.');
    }
}
