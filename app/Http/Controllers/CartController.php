<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    private const SESSION_KEY = 'cart';

    /**
     * Productos del carrito guardados en la sesión, con los datos de su negocio.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function items(): array
    {
        $cart = session(self::SESSION_KEY, []);

        if ($cart === []) {
            return [];
        }

        $products = Product::with('business')->whereIn('id', array_keys($cart))->get()->keyBy('id');

        return collect($cart)
            ->filter(fn ($quantity, $productId) => $products->has($productId))
            ->map(function ($quantity, $productId) use ($products) {
                $product = $products[$productId];

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => (float) $product->price,
                    'unit' => $product->unit ?? 'unidad',
                    'image' => $product->image,
                    'quantity' => (int) $quantity,
                    'provider' => [
                        'id' => (string) $product->business->id,
                        'name' => $product->business->name,
                        'phone' => $product->business->phone,
                    ],
                ];
            })
            ->values()
            ->all();
    }

    public static function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function index(): JsonResponse
    {
        return response()->json(self::items());
    }

    /**
     * Añade un producto (o suma la cantidad si ya estaba).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Product::with('business')->findOrFail($validated['product_id']);

        if (! $product->is_available || ! $product->business->is_open) {
            return response()->json(['message' => 'Este producto no está disponible hoy.'], 422);
        }

        $cart = session(self::SESSION_KEY, []);
        $cart[$product->id] = ($cart[$product->id] ?? 0) + ($validated['quantity'] ?? 1);
        session([self::SESSION_KEY => $cart]);

        return response()->json(self::items());
    }

    /**
     * Cambia la cantidad de un producto del carrito.
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = session(self::SESSION_KEY, []);

        if (isset($cart[$product->id])) {
            $cart[$product->id] = $validated['quantity'];
            session([self::SESSION_KEY => $cart]);
        }

        return response()->json(self::items());
    }

    public function destroy(Product $product): JsonResponse
    {
        $cart = session(self::SESSION_KEY, []);
        unset($cart[$product->id]);
        session([self::SESSION_KEY => $cart]);

        return response()->json(self::items());
    }
}
