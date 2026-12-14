{{-- Horario de atención sin escribir: se tocan los días y se elige la hora de abrir y cerrar --}}
@props(['value' => '', 'name' => 'schedule', 'card' => false])
@php
    // card = dentro de una tarjeta blanca (panel del negocio); si no, fondo oscuro del sitio
    $muted = $card ? 'text-gray-500' : 'text-zinc-400';
    $off = $card ? 'bg-white text-gray-600 border-gray-200 hover:border-gray-300' : 'bg-field text-zinc-400 border-white/10 hover:text-white';
    $field = $card ? 'bg-white border-gray-200 text-gray-800' : 'bg-field border-white/10 text-white';
    $body = $card ? 'text-gray-700' : 'text-zinc-300';
    $strong = $card ? 'text-gray-900' : 'text-white';
    $box = $card ? 'bg-gray-50 border border-gray-100' : 'bg-raised';
@endphp

<div x-data="schedulePicker(@js($value))" {{ $attributes->class(['space-y-3']) }}>
    <input type="hidden" name="{{ $name }}" :value="text">

    <div>
        <p class="mb-2 text-xs font-bold {{ $muted }}">¿Qué días abres?</p>
        <div class="flex flex-wrap gap-1.5">
            <template x-for="(day, index) in dayNames" :key="index">
                <button type="button" @click="toggleDay(index)" :title="day" :aria-pressed="days.includes(index)"
                    :class="days.includes(index) ? 'bg-brand text-white border-transparent' : '{{ $off }}'"
                    class="h-10 min-w-10 rounded-xl border px-2.5 text-sm font-bold transition-colors"
                    x-text="day.slice(0, 3)"></button>
            </template>
        </div>
        <div class="mt-2 flex flex-wrap gap-3 text-xs font-bold text-primary">
            <button type="button" @click="preset('semana')" class="hover:underline">Lunes a viernes</button>
            <button type="button" @click="preset('sabado')" class="hover:underline">Lunes a sábado</button>
            <button type="button" @click="preset('todos')" class="hover:underline">Todos los días</button>
        </div>
    </div>

    <div>
        <p class="mb-2 text-xs font-bold {{ $muted }}">¿A qué hora?</p>
        <div class="grid grid-cols-2 gap-2" x-show="!allDay">
            <label class="block">
                <span class="mb-1 block text-[11px] font-bold {{ $muted }}">Abre</span>
                <select x-model.number="open" class="w-full rounded-xl border {{ $field }} p-2.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <template x-for="time in times" :key="time.value">
                        <option :value="time.value" x-text="time.label" :selected="time.value === open"></option>
                    </template>
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-[11px] font-bold {{ $muted }}">Cierra</span>
                <select x-model.number="close" class="w-full rounded-xl border {{ $field }} p-2.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <template x-for="time in times" :key="time.value">
                        <option :value="time.value" x-text="time.label" :selected="time.value === close"></option>
                    </template>
                </select>
            </label>
        </div>
        <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-sm {{ $body }}">
            <input type="checkbox" x-model="allDay" class="h-4 w-4 rounded border-white/20 accent-[#1652a8]">
            Abierto las 24 horas
        </label>
    </div>

    <p class="flex items-center gap-2 rounded-xl {{ $box }} px-3 py-2 text-sm {{ $body }}">
        <x-lucide-clock class="h-4 w-4 shrink-0 text-primary" />
        <span>Así lo verán: <b class="{{ $strong }}" x-text="text"></b></span>
    </p>
</div>
