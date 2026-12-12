<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * El dueño edita el precio o marca el producto como agotado/disponible.
     */
    public function update(Request $request, Business $business, Product $product): JsonResponse
    {
        abort_unless($business->isOwnedBy($request->user()) && $product->business_id === $business->id, 403);

        $validated = $request->validate([
            'price' => ['sometimes', 'numeric', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('is_available', $validated)) {
            $validated['unavailable_reason'] = $validated['is_available'] ? null : 'Agotado por el día de hoy';
        }

        $product->update($validated);

        return response()->json([
            'id' => $product->id,
            'price' => (float) $product->price,
            'isAvailable' => $product->is_available,
        ]);
    }
}
