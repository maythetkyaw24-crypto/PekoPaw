<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'order_item_id' => ['required', 'integer'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();

        // Only products the customer bought and received can be reviewed, once each.
        $item = OrderItem::whereHas('order', fn ($o) => $o->where('user_id', $user->user_id)->where('order_status', 'delivered'))
            ->findOrFail($data['order_item_id']);

        ProductReview::updateOrCreate(
            ['product_id' => $item->product_id, 'user_id' => $user->user_id],
            ['order_item_id' => $item->order_item_id, 'rating' => $data['rating'], 'comment' => $data['comment'] ?? null, 'is_visible' => true],
        );

        return back()->with('success', 'Thanks for your review!');
    }
}
