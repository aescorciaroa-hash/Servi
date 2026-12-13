@props(['event'])

<article class="dark relative overflow-hidden rounded-[1.75rem] border border-white/10 bg-zinc-950 min-h-[200px] flex flex-col justify-end p-5 shadow-xl">
    @if ($event->image)
        <img src="{{ $event->image }}" alt="{{ $event->title }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-70" />
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-black via-black/60 to-black/10"></div>
    <div class="absolute top-4 left-4 tone-violet rounded-2xl bg-brand px-3 py-2 text-center leading-none text-white shadow-lg">
        <span class="block text-xl font-black">{{ $event->starts_at->format('d') }}</span>
        <span class="block text-[10px] font-bold uppercase">{{ $event->starts_at->translatedFormat('M') }}</span>
    </div>
    <div class="relative">
        <h3 class="text-lg font-black text-white leading-tight">{{ $event->title }}</h3>
        <p class="mt-1 text-xs text-white/80 flex items-center gap-1.5">
            <x-lucide-clock class="w-3.5 h-3.5" /> {{ $event->starts_at->format('h:i a') }}
            @if ($event->place) · <x-lucide-map-pin class="w-3.5 h-3.5" /> {{ $event->place }} @endif
        </p>
        @if ($event->description)
            <p class="mt-2 text-xs text-white/70 line-clamp-2">{{ $event->description }}</p>
        @endif
        @if ($event->sponsor_name)
            <p class="mt-2 text-[10px] font-black uppercase tracking-wider text-gold-ink">Patrocina: {{ $event->sponsor_name }}</p>
        @endif
    </div>
</article>
