<div class="tone-violet flex overflow-hidden rounded-2xl border border-white/5 bg-raised {{ $past ? 'opacity-70' : '' }}">
    <div class="relative w-28 shrink-0 bg-brand/15">
        @if ($event->image)
            <img src="{{ \App\Support\Thumb::url($event->image, 320) }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover {{ $past ? 'grayscale' : '' }}" />
        @endif
        <div class="absolute left-2 top-2 w-12 rounded-xl {{ $past ? 'bg-[#525252]' : 'bg-brand' }} py-1.5 text-center text-[#ffffff] shadow-lg">
            <span class="block text-lg font-black leading-none">{{ $event->starts_at->format('d') }}</span>
            <span class="block text-[10px] font-bold uppercase">{{ $event->starts_at->translatedFormat('M') }}</span>
        </div>
    </div>
    <div class="flex min-w-0 flex-1 flex-col p-4">
        <p class="truncate font-extrabold text-white">{{ $event->title }}</p>
        <p class="mt-1 flex items-center gap-1.5 text-xs text-gray-400"><x-lucide-clock class="h-3.5 w-3.5" /> {{ $event->starts_at->translatedFormat('D j M · h:i a') }}</p>
        @if ($event->place)<p class="mt-0.5 flex items-center gap-1.5 truncate text-xs text-gray-400"><x-lucide-map-pin class="h-3.5 w-3.5 shrink-0" /> {{ $event->place }}</p>@endif
        <div class="mt-auto flex items-center justify-between gap-2 pt-3">
            @if ($event->sponsor_name)
                <span class="pill pill-info no-dot truncate">Patrocina {{ $event->sponsor_name }}</span>
            @else
                <span class="text-[11px] font-semibold text-gray-500">{{ $past ? 'Finalizado' : $event->starts_at->diffForHumans() }}</span>
            @endif
            <form method="POST" action="{{ route('admin.eventos.destroy', $event) }}" onsubmit="return confirm('¿Eliminar este evento?')">
                @csrf @method('DELETE')
                <button class="flex h-8 w-8 items-center justify-center rounded-lg border border-red-500/30 text-loss hover:bg-red-500/10" title="Eliminar"><x-lucide-trash-2 class="h-3.5 w-3.5" /></button>
            </form>
        </div>
    </div>
</div>
