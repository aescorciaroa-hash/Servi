@props(['outline' => false])

{{-- Icono oficial de Comercity (public/images/servigo-icon.*). "outline" se conserva por compatibilidad. --}}
<img src="{{ asset('images/servigo-icon.webp') }}?v=2026d" alt="Comercity" decoding="async"
    {{ $attributes->merge(['width' => 24, 'height' => 24])->except(['role', 'aria-label']) }} />
