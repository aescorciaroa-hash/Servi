{{-- Aviso dentro de las páginas de acceso (éxito, información o error) --}}
@props(['type' => 'info', 'icon' => 'lucide-info'])

@php
    $styles = match ($type) {
        'success' => 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300 light:text-emerald-700',
        'warning' => 'bg-amber-500/10 border-amber-500/30 text-amber-300 light:text-amber-700',
        'error' => 'bg-red-500/10 border-red-500/30 text-red-300 light:text-red-700',
        default => 'bg-blue-500/10 border-blue-500/30 text-blue-300 light:text-blue-700',
    };
@endphp

<div {{ $attributes->class(['flex items-start gap-3 rounded-2xl border p-4 text-sm leading-snug', $styles]) }} role="alert">
    <x-dynamic-component :component="$icon" class="mt-0.5 h-5 w-5 flex-shrink-0" />
    <div>{{ $slot }}</div>
</div>
