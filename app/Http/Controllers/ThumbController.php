<?php

namespace App\Http\Controllers;

use App\Support\Thumb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Genera (una sola vez) la versión reducida de una foto y la guarda en
 * public/thumbs/{ancho}/{ruta}.webp. Las siguientes visitas las sirve el
 * servidor web directo, porque el archivo ya existe.
 */
class ThumbController extends Controller
{
    public function __invoke(int $width, string $path): Response|RedirectResponse
    {
        abort_unless(in_array($width, Thumb::WIDTHS, true), 404);
        $path = substr($path, 0, -strlen('.webp')); // la URL termina en .webp
        abort_if(str_contains($path, '..'), 404);

        $source = public_path($path);
        $real = realpath($source);
        $allowed = array_filter([realpath(public_path('uploads')), realpath(public_path('images'))]);

        abort_unless($real && collect($allowed)->contains(fn ($dir) => str_starts_with($real, $dir.DIRECTORY_SEPARATOR)), 404);

        // Sin GD con WebP: se entrega la foto original
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return redirect('/'.$path, 302);
        }

        // Las fotos de celular (4000 px) necesitan bastante memoria para abrirse
        @ini_set('memory_limit', '512M');
        @set_time_limit(60);

        try {
            $image = @imagecreatefromstring((string) file_get_contents($real));
        } catch (\Throwable) {
            $image = false;
        }
        if ($image === false) {
            return redirect('/'.$path, 302);
        }

        $originalWidth = imagesx($image);
        $originalHeight = imagesy($image);
        $newWidth = min($width, $originalWidth);
        $newHeight = max(1, (int) round($originalHeight * $newWidth / $originalWidth));

        $thumb = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);

        ob_start();
        $ok = @imagewebp($thumb, null, 74);
        $data = (string) ob_get_clean();
        if (! $ok || $data === '') {
            return redirect('/'.$path, 302);
        }
        imagedestroy($image);
        imagedestroy($thumb);

        $target = public_path("thumbs/{$width}/{$path}.webp");
        if (! is_dir(dirname($target))) {
            @mkdir(dirname($target), 0755, true);
        }
        @file_put_contents($target, $data);

        return response($data, 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
