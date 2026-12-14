{{-- Encabezado de cada módulo: ícono con su color, título, descripción y acciones a la derecha --}}
@props(['title', 'subtitle' => null, 'icon' => 'lucide-layout-dashboard', 'tone' => 'tone-green', 'eyebrow' => 'Administración', 'glow' => null])

<div class="{{ $tone }} relative overflow-hidden rounded-[2rem] border border-white/5 bg-surface p-6 sm:p-8 shadow-xl">
    {{-- Fondo: brillo del color del módulo y cuadrícula suave --}}
    <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-brand/20 blur-3xl"></div>
    <div class="pointer-events-none absolute inset-0 opacity-[0.35] [background-image:radial-gradient(color-mix(in_srgb,var(--color-primary)_22%,transparent)_1px,transparent_1px)] [background-size:18px_18px] [mask-image:linear-gradient(to_left,black,transparent_60%)]"></div>

    <div class="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
        <div class="flex items-start gap-4">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand text-[#ffffff] shadow-lg shadow-brand/30">
                <x-dynamic-component :component="$icon" class="h-7 w-7" />
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-black uppercase tracking-[0.18em] text-primary">{{ $eyebrow }}</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1.5 max-w-3xl text-sm font-medium leading-relaxed text-gray-400">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        @if ($slot->isNotEmpty())
            <div class="shrink-0">{{ $slot }}</div>
        @endif
    </div>
</div>
