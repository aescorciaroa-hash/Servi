{{-- Tarjeta de cifra: ícono de color, etiqueta, número grande y nota --}}
@props(['label', 'value', 'hint' => null, 'icon' => 'lucide-circle', 'tone' => 'tone-green', 'href' => null, 'valueClass' => 'text-white', 'alert' => false])

@php($classes = $tone.' group relative overflow-hidden rounded-3xl border bg-surface p-5 shadow-lg transition-all '.($alert ? 'border-primary/40' : 'border-white/5').($href ? ' hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-xl' : ''))

@if ($href)<a href="{{ $href }}" class="{{ $classes }}">@else<div class="{{ $classes }}">@endif
    <div class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full bg-brand/10 blur-2xl transition-opacity group-hover:opacity-100"></div>
    <div class="relative flex items-start justify-between gap-3">
        <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">{{ $label }}</p>
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand/12 text-primary">
            <x-dynamic-component :component="$icon" class="h-4.5 w-4.5" />
        </span>
    </div>
    <p class="relative mt-2 text-2xl font-black tracking-tight sm:text-3xl {{ $valueClass }}">{{ $value }}</p>
    @if ($hint || $alert)
        <p class="relative mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-gray-500">
            @if ($alert)<span class="h-2 w-2 animate-pulse rounded-full bg-primary"></span>@endif
            {{ $hint }}
            @if ($href)<x-lucide-arrow-right class="ml-auto h-3.5 w-3.5 text-primary opacity-0 transition-opacity group-hover:opacity-100" />@endif
        </p>
    @endif
@if ($href)</a>@else</div>@endif
