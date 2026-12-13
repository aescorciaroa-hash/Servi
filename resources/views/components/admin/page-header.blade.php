@props(['title', 'subtitle' => null, 'glow' => 'bg-[#ff6b00]/10'])

<div class="bg-surface rounded-[2rem] p-8 shadow-2xl border border-white/5 relative overflow-hidden flex flex-col md:flex-row md:items-center justify-between gap-6">
    <div class="absolute top-0 right-0 w-64 h-64 {{ $glow }} rounded-full blur-3xl -mr-20 -mt-20"></div>
    <div class="relative z-10">
        <h1 class="text-3xl font-extrabold text-white tracking-tight mb-2">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-gray-400 font-medium">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="relative z-10">{{ $slot }}</div>
    @endif
</div>
