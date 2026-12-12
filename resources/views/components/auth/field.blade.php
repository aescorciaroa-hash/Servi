{{-- Campo de texto del login/registro: etiqueta, ícono a la izquierda y mensaje de error --}}
@props(['name', 'label', 'icon' => null, 'type' => 'text', 'value' => null, 'labelAside' => null])

<div>
    <div class="mb-2.5 flex items-center justify-between gap-3">
        <label for="{{ $name }}" class="text-sm font-semibold text-zinc-100 light:text-zinc-800">{{ $label }}</label>
        {{ $labelAside }}
    </div>
    <div class="relative">
        @if ($icon)
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5 text-zinc-400 light:text-zinc-500">
                <x-dynamic-component :component="$icon" class="h-5 w-5" />
            </div>
        @endif
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $value ?? old($name) }}"
            {{ $attributes->class([
                'block h-14 w-full rounded-full border bg-[#1d1d1d] light:bg-zinc-50 text-[15px] text-white light:text-zinc-900 placeholder:text-zinc-500 light:placeholder:text-zinc-400 outline-none transition focus:border-[#ff6b00] focus:ring-2 focus:ring-[#ff6b00]/25',
                'pl-14 pr-5' => $icon,
                'px-6' => ! $icon,
                'border-red-500/60' => $errors->has($name),
                'border-white/[0.08] light:border-zinc-200' => ! $errors->has($name),
            ]) }}
        >
    </div>
    @error($name)
        <p class="mt-2 pl-4 text-xs font-medium text-red-400 light:text-red-600">{{ $message }}</p>
    @enderror
</div>
