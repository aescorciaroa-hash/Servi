<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda las fotos que suben los negocios en public/uploads.
 *
 * Si el servidor tiene GD, la foto se reduce (máx. 1600 px) y se guarda
 * en WebP para que cargue rápido en celulares; si no, se guarda tal cual.
 */
class ImageUploader
{
    /** Prefijo de los archivos subidos por los negocios (solo esos se borran) */
    private const PREFIX = 'media_';

    public static function store(UploadedFile $file, string $folder, int $maxSize = 1600): string
    {
        $name = self::PREFIX.$folder.'_'.now()->format('YmdHis').'_'.Str::lower(Str::random(8));

        $webp = self::toWebp($file, $maxSize);

        if ($webp !== null) {
            Storage::disk('uploads')->put($name.'.webp', $webp);

            return '/uploads/'.$name.'.webp';
        }

        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $file->storeAs('', $name.'.'.$extension, 'uploads');

        return '/uploads/'.$name.'.'.$extension;
    }

    /**
     * Borra una foto que se subió con este servicio (las de ejemplo o externas no se tocan).
     */
    public static function delete(?string $url): void
    {
        // Solo nombres generados aquí: media_<carpeta>_<fecha>_<aleatorio>.<ext>
        if ($url && preg_match('#^/uploads/('.self::PREFIX.'[a-z]+_\d{14}_[a-z0-9]{8}\.(webp|jpe?g|png))$#', $url, $match)) {
            Storage::disk('uploads')->delete($match[1]);
        }
    }

    private static function toWebp(UploadedFile $file, int $maxSize): ?string
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            return null;
        }

        $source = self::applyExifRotation($source, $file);

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSize / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $image = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        $ok = imagewebp($image, null, 82);
        $data = ob_get_clean();

        imagedestroy($source);
        imagedestroy($image);

        return $ok && $data ? $data : null;
    }

    /**
     * Las fotos del celular traen la orientación en EXIF: se endereza antes de guardar.
     */
    private static function applyExifRotation(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
