<?php

namespace App\Support;

/**
 * Versiones reducidas (WebP) de las fotos del sitio, según dónde se muestran.
 *
 * Thumb::url('/uploads/foto.jpg', 640) => '/thumbs/640/uploads/foto.jpg.webp'
 * La primera visita la genera ThumbController y la guarda en public/thumbs; desde
 * ahí el servidor la entrega directo como archivo, sin pasar por PHP.
 */
class Thumb
{
    /** Anchos permitidos (evita que se generen tamaños arbitrarios) */
    public const WIDTHS = [160, 320, 640, 960, 1280];

    public const PATTERN = '(?:uploads|images)/[A-Za-z0-9_\-./]+\.(?:jpe?g|png|webp)';

    public static function url(?string $url, int $width): ?string
    {
        if (! $url) {
            return $url;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $host = parse_url($url, PHP_URL_HOST);

        // Solo fotos propias del sitio (no externas, ni SVG, ni con parámetros)
        if (($host && $host !== request()->getHost()) || str_contains($url, '?')
            || ! preg_match('#^/'.self::PATTERN.'$#', $path) || str_contains($path, '..')) {
            return $url;
        }

        $width = collect(self::WIDTHS)->first(fn ($w) => $w >= $width) ?? last(self::WIDTHS);

        return '/thumbs/'.$width.$path.'.webp';
    }

    /** srcset para <img>, ej: "…/640/… 640w, …/1280/… 1280w" */
    public static function srcset(?string $url, array $widths): string
    {
        return collect($widths)
            ->map(fn ($w) => self::url($url, $w).' '.$w.'w')
            ->implode(', ');
    }
}
