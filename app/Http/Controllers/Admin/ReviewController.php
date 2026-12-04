<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;

class ReviewController extends Controller
{
    public function index()
    {
        return view('admin.reviews.index', [
            'reviews' => ProductReview::with('user', 'product')->latest()->paginate(20),
            'average' => round((float) ProductReview::where('is_visible', true)->avg('rating'), 1),
        ]);
    }

    /** Hide or show a review on the shop. */
    public function toggle(ProductReview $review)
    {
        $review->update(['is_visible' => ! $review->is_visible]);

        return back()->with('success', $review->is_visible ? 'Review is visible again.' : 'Review hidden.');
    }
}
