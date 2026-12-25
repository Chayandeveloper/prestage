<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function createReview(Request $request)
    {
        $user = $request->user();
        $review = Review::create([
            'reviewer_id' => $user->id,
            'reviewer_model' => $request->reviewerModel ?? 'User',
            'reviewee_id' => $request->revieweeId ?? $request->reviewee_id,
            'reviewee_model' => $request->revieweeModel ?? 'Performer',
            'event_id' => $request->eventId ?? $request->event_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return response()->json($review, 201);
    }

    public function getReviews($revieweeId)
    {
        $reviews = Review::where('reviewee_id', $revieweeId)
            ->with('reviewer:id,name')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($reviews);
    }
}
