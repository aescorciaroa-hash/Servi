<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Guardar o quitar un negocio de favoritos (el corazón).
 */
class FavoriteController extends Controller
{
    public function toggle(Request $request, Business $business): JsonResponse
    {
        $result = $request->user()->favorites()->toggle($business->id);

        return response()->json([
            'favorite' => count($result['attached']) > 0,
            'count' => $request->user()->favorites()->count(),
        ]);
    }
}
