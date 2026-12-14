@props(['text', 'hint' => null, 'icon' => 'lucide-check-circle-2'])

<div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-white/10 bg-raised/50 px-6 py-10 text-center">
    <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand/12 text-primary">
        <x-dynamic-component :component="$icon" class="h-6 w-6" />
    </span>
    <p class="text-sm font-bold text-gray-300">{{ $text }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
</div>
