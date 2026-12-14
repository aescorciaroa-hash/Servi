{{-- Bloque de contenido con encabezado (ícono, título, conteo) y acciones opcionales --}}
@props(['title', 'subtitle' => null, 'icon' => null, 'tone' => 'tone-green', 'count' => null, 'flush' => false])

<section {{ $attributes->merge(['class' => $tone.' rounded-[1.75rem] border border-white/5 bg-surface shadow-lg']) }}>
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-white/5 px-5 py-4 sm:px-6">
        <div class="flex min-w-0 items-center gap-3">
            @if ($icon)
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand/12 text-primary">
                    <x-dynamic-component :component="$icon" class="h-5 w-5" />
                </span>
            @endif
            <div class="min-w-0">
                <h2 class="flex items-center gap-2 text-base font-extrabold text-white sm:text-lg">
                    {{ $title }}
                    @if (! is_null($count))
                        <span class="rounded-full bg-brand/15 px-2 py-0.5 text-xs font-black text-primary">{{ $count }}</span>
                    @endif
                </h2>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs font-medium text-gray-500">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        @isset($actions)
            <div class="flex items-center gap-2">{{ $actions }}</div>
        @endisset
    </header>
    <div class="{{ $flush ? '' : 'p-5 sm:p-6' }}">
        {{ $slot }}
    </div>
</section>
