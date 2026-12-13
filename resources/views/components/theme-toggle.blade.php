{{-- Botón para cambiar entre modo claro (base) y modo oscuro --}}
<button
    type="button"
    @click="$store.theme.toggle()"
    {{ $attributes->class(['flex items-center justify-center rounded-full border border-white/[0.1] bg-raised text-[#ff6b00] transition-all duration-200 hover:bg-field hover:border-white/20']) }}
    x-bind:title="$store.theme.dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
    x-bind:aria-label="$store.theme.dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
>
    <x-lucide-moon class="h-[45%] w-[45%]" x-show="! $store.theme.dark" />
    <x-lucide-sun class="h-[45%] w-[45%]" x-show="$store.theme.dark" x-cloak />
</button>
