<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Business;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Publica la reseña del cliente y actualiza la calificación del negocio.
     */
    public function store(StoreReviewRequest $request, Business $business): RedirectResponse
    {
        if ($business->isOwnedBy($request->user())) {
            return back()->withErrors(['comment' => 'No puedes calificar tu propio negocio.']);
        }

        $business->reviews()->create([
            'user_id' => $request->user()->id,
            'rating' => $request->validated('rating'),
            'comment' => trim($request->validated('comment')),
            'verified_purchase' => true,
        ]);

        // Promedio real de las reseñas publicadas
        $business->update([
            'reviews_count' => $business->reviews()->count(),
            'rating' => round((float) $business->reviews()->avg('rating'), 2),
        ]);

        return redirect()
            ->to(route('provider.show', $business).'?tab=reviews')
            ->with('review_published', true);
    }

    /**
     * Marca o desmarca una reseña como útil ("¿Te fue útil?").
     */
    public function like(Request $request, Review $review): JsonResponse
    {
        $liked = $request->session()->get('liked_reviews', []);
        $isLiked = in_array($review->id, $liked, true);

        if ($isLiked) {
            $review->decrement('likes');
            $liked = array_values(array_diff($liked, [$review->id]));
        } else {
            $review->increment('likes');
            $liked[] = $review->id;
        }

        $request->session()->put('liked_reviews', $liked);

        return response()->json([
            'likes' => $review->likes,
            'isLiked' => ! $isLiked,
        ]);
    }
}
