{{-- Campo de contraseña con botón para mostrarla u ocultarla --}}
@props(['name', 'label', 'icon' => 'lucide-lock', 'labelAside' => null, 'confirms' => null])

<div
    x-data="{ show: false, matches: false, check() { const other = document.getElementById(@js($confirms)); this.matches = !! other && other.value !== '' && other.value === this.$refs.input.value; } }"
    @if ($confirms) @input.window="check()" @endif
>
    <div class="mb-2.5 flex items-center justify-between gap-3">
        <label for="{{ $name }}" class="text-sm font-semibold text-zinc-100 light:text-zinc-800">{{ $label }}</label>
        {{ $labelAside }}
    </div>
    <div class="relative">
        <div
            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5 text-zinc-400 light:text-zinc-500 transition-colors"
            @if ($confirms) x-bind:class="matches && 'text-[#ff6b00]! light:text-[#ff6b00]!'" @endif
        >
            <x-dynamic-component :component="$confirms ? 'lucide-circle-check' : $icon" class="h-5 w-5" />
        </div>
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            x-ref="input"
            x-bind:type="show ? 'text' : 'password'"
            type="password"
            placeholder="••••••••"
            {{ $attributes->class([
                'block h-14 w-full rounded-full border bg-[#1d1d1d] light:bg-zinc-50 pl-14 pr-14 text-[15px] text-white light:text-zinc-900 placeholder:text-zinc-500 light:placeholder:text-zinc-400 outline-none transition focus:border-[#ff6b00] focus:ring-2 focus:ring-[#ff6b00]/25',
                'border-red-500/60' => $errors->has($name),
                'border-white/[0.08] light:border-zinc-200' => ! $errors->has($name),
            ]) }}
        >
        <button
            type="button"
            @click="show = ! show"
            class="absolute inset-y-0 right-0 flex items-center pr-5 text-zinc-400 light:text-zinc-500 transition-colors hover:text-white light:hover:text-zinc-900"
            x-bind:aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'"
        >
            <x-lucide-eye class="h-5 w-5" x-show="! show" />
            <x-lucide-eye-off class="h-5 w-5" x-show="show" x-cloak />
        </button>
    </div>
    @error($name)
        <p class="mt-2 pl-4 text-xs font-medium text-red-400 light:text-red-600">{{ $message }}</p>
    @enderror
</div>
