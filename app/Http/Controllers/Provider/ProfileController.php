<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * El dueño actualiza los datos, las fotos y la galería de su negocio.
 */
class ProfileController extends Controller
{
    /** Máximo de fotos en la galería */
    public const GALLERY_LIMIT = 12;

    private const PAYMENT_METHODS = ['nequi', 'daviplata', 'bancos', 'efectivo'];

    /**
     * Datos del negocio: nombre, presentación, horario, dirección, WhatsApp y pagos aceptados.
     */
    public function update(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($request, $business);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 +()-]{7,30}$/'],
            'payment_methods' => ['nullable', 'array'],
            'payment_methods.*' => ['in:'.implode(',', self::PAYMENT_METHODS)],
        ], [
            'phone.regex' => 'Escribe el celular solo con números (ej. 312 345 6789).',
        ], [
            'name' => 'nombre del negocio', 'description' => 'presentación', 'schedule' => 'horario',
            'address' => 'dirección', 'phone' => 'celular / WhatsApp',
        ]);

        $business->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'schedule' => $validated['schedule'] ?? null,
            'address' => $validated['address'],
            'phone' => $validated['phone'],
            'payment_methods' => array_values(array_intersect(self::PAYMENT_METHODS, $validated['payment_methods'] ?? [])) ?: ['efectivo'],
        ]);

        return $this->back($business, 'settings')->with('success', 'Datos del negocio guardados.');
    }

    /**
     * Logo y foto de portada.
     */
    public function photos(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($request, $business);

        $request->validate([
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [], ['avatar' => 'logo', 'cover' => 'portada']);

        if (! $request->hasFile('avatar') && ! $request->hasFile('cover')) {
            return $this->back($business, 'profile')->withErrors(['avatar' => 'Elige una foto para el logo o la portada.']);
        }

        if ($request->hasFile('avatar')) {
            ImageUploader::delete($business->avatar);
            $business->avatar = ImageUploader::store($request->file('avatar'), 'logo', 600);
        }

        if ($request->hasFile('cover')) {
            // Una sola portada para la tarjeta del directorio y el encabezado del perfil
            ImageUploader::delete($business->image_banner);
            ImageUploader::delete($business->cover_image);
            $business->image_banner = $business->cover_image = ImageUploader::store($request->file('cover'), 'portada');
        }

        $business->save();

        return $this->back($business, 'profile')->with('success', 'Fotos actualizadas.');
    }

    public function galleryStore(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($request, $business);

        $gallery = $business->gallery ?? [];
        $room = self::GALLERY_LIMIT - count($gallery);

        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.max(1, $room)],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'photos.max' => 'Tu galería admite máximo '.self::GALLERY_LIMIT.' fotos. Te quedan '.max(0, $room).'.',
        ], ['photos' => 'fotos', 'photos.*' => 'foto']);

        if ($room <= 0) {
            return $this->back($business, 'gallery')->withErrors(['photos' => 'Tu galería ya tiene '.self::GALLERY_LIMIT.' fotos. Elimina alguna para subir otra.']);
        }

        foreach ($request->file('photos') as $photo) {
            $gallery[] = ImageUploader::store($photo, 'galeria');
        }

        $business->update(['gallery' => array_values($gallery)]);

        return $this->back($business, 'gallery')->with('success', 'Fotos agregadas a tu galería.');
    }

    public function galleryDestroy(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeOwner($request, $business);

        $url = (string) $request->input('photo');
        $gallery = $business->gallery ?? [];

        abort_unless(in_array($url, $gallery, true), 404);

        ImageUploader::delete($url);
        $business->update(['gallery' => array_values(array_filter($gallery, fn ($item) => $item !== $url))]);

        return $this->back($business, 'gallery')->with('success', 'Foto eliminada.');
    }

    private function authorizeOwner(Request $request, Business $business): void
    {
        abort_unless($business->isOwnedBy($request->user()), 403);
    }

    private function back(Business $business, string $panel): RedirectResponse
    {
        return redirect()->route('provider.show', ['business' => $business, 'panel' => $panel]);
    }
}
