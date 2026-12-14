{{-- Iniciales de color (o la foto/logo si hay) --}}
@props(['name' => '?', 'src' => null, 'size' => 'h-10 w-10 text-sm', 'square' => false])

@php
    $tones = ['tone-green', 'tone-teal', 'tone-coral', 'tone-violet', 'tone-amber'];
    $tone = $tones[crc32((string) $name) % count($tones)];
    $initials = collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $shape = $square ? 'rounded-xl' : 'rounded-full';
@endphp

@if ($src && ! str_contains($src, 'servigo-logo'))
    <span {{ $attributes->merge(['class' => "$size $shape inline-flex shrink-0 items-center justify-center overflow-hidden border border-white/10 bg-[#ffffff]"]) }}>
        <img src="{{ \App\Support\Thumb::url($src, 160) }}" alt="" loading="lazy" class="h-full w-full object-contain p-0.5" />
    </span>
@else
    <span {{ $attributes->merge(['class' => "$tone $size $shape inline-flex shrink-0 items-center justify-center bg-brand/15 font-black text-primary"]) }}>{{ $initials ?: '?' }}</span>
@endif
