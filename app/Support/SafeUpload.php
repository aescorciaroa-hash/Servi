<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Subidas seguras: la extensión sale del contenido real del archivo (nunca del
 * nombre que manda el usuario) y solo se aceptan imágenes y PDF. Así nadie puede
 * subir un ".php" disfrazado de foto.
 */
class SafeUpload
{
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public const DOCUMENT_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /** Carpeta privada (storage/app/private/documentos): no se puede abrir desde internet */
    public const PRIVATE_DIR = 'documentos';

    public static function extension(UploadedFile $file, array $allowed = self::IMAGE_EXTENSIONS): string
    {
        $extension = strtolower((string) $file->extension());

        return in_array($extension, $allowed, true) ? $extension : ($allowed[0] ?? 'jpg');
    }

    /**
     * Foto pública (logos, portadas, anuncios): public/uploads.
     */
    public static function publicImage(UploadedFile $file, string $prefix): string
    {
        $fileName = $prefix.'_'.time().'_'.Str::random(12).'.'.self::extension($file);
        $file->storeAs('', $fileName, 'uploads');

        return '/uploads/'.$fileName;
    }

    /**
     * Documento privado (cédula, RUT, comprobantes de pago): solo lo ve el administrador.
     */
    public static function privateDocument(UploadedFile $file, string $prefix): string
    {
        $fileName = $prefix.'_'.time().'_'.Str::random(24).'.'.self::extension($file, self::DOCUMENT_EXTENSIONS);
        Storage::disk('local')->putFileAs(self::PRIVATE_DIR, $file, $fileName);

        return '/admin/archivos/'.$fileName;
    }
}
