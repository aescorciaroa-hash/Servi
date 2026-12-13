<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Product;
use App\Services\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Catálogo / menú del negocio: el dueño crea, edita y elimina sus productos o servicios.
 */
class ProductController extends Controller
{
    /** Máximo de productos por negocio */
    public const LIMIT = 150;

    public function store(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($request, $business);

        if ($business->products()->count() >= self::LIMIT) {
            return $this->back($business)->withErrors(['product' => 'Llegaste al máximo de '.self::LIMIT.' productos.']);
        }

        $data = $this->validated($request);
        $data['image'] = $request->hasFile('image') ? ImageUploader::store($request->file('image'), 'producto', 1200) : null;
        $data['is_available'] = $request->boolean('is_available', true);
        $data['unavailable_reason'] = $data['is_available'] ? null : 'No disponible por ahora';

        $business->products()->create($data);

        return $this->back($business)->with('success', 'Producto agregado a tu catálogo.');
    }

    /**
     * Edición completa desde el formulario del panel.
     */
    public function save(Request $request, Business $business, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $business, $product);

        $data = $this->validated($request);
        $data['is_available'] = $request->boolean('is_available');
        $data['unavailable_reason'] = $data['is_available'] ? null : 'No disponible por ahora';

        if ($request->hasFile('image')) {
            ImageUploader::delete($product->image);
            $data['image'] = ImageUploader::store($request->file('image'), 'producto', 1200);
        } elseif ($request->boolean('remove_image')) {
            ImageUploader::delete($product->image);
            $data['image'] = null;
        }

        $product->update($data);

        return $this->back($business)->with('success', 'Producto actualizado.');
    }

    /**
     * Cambio rápido desde la tarjeta del producto: precio o agotado/disponible.
     */
    public function update(Request $request, Business $business, Product $product): JsonResponse
    {
        $this->authorizeProduct($request, $business, $product);

        $validated = $request->validate([
            'price' => ['sometimes', 'numeric', 'min:0', 'max:100000000'],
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

    public function destroy(Request $request, Business $business, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $business, $product);

        ImageUploader::delete($product->image);
        $product->delete();

        return $this->back($business)->with('success', 'Producto eliminado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'unit' => ['nullable', 'string', 'max:50'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [], [
            'name' => 'nombre', 'category' => 'sección', 'description' => 'descripción',
            'price' => 'precio', 'unit' => 'unidad', 'image' => 'foto',
        ]) + ['category' => null, 'description' => null, 'unit' => null];
    }

    private function authorizeOwner(Request $request, Business $business): void
    {
        abort_unless($business->isOwnedBy($request->user()), 403);
    }

    private function authorizeProduct(Request $request, Business $business, Product $product): void
    {
        abort_unless($business->isOwnedBy($request->user()) && $product->business_id === $business->id, 403);
    }

    private function back(Business $business): RedirectResponse
    {
        return redirect()->route('provider.show', ['business' => $business, 'panel' => 'menu']);
    }
}
