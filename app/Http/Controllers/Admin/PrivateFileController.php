<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SafeUpload;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Entrega al administrador los documentos privados (cédulas, RUT, comprobantes).
 */
class PrivateFileController extends Controller
{
    public function __invoke(string $file): StreamedResponse
    {
        abort_unless(preg_match('/^[A-Za-z0-9_\-]+\.(jpe?g|png|webp|gif|pdf)$/', $file), 404);

        $path = SafeUpload::PRIVATE_DIR.'/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }
}
