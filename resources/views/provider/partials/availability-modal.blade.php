{{-- Gestión de disponibilidad del negocio y del stock (solo el dueño) --}}
<div x-show="isAvailabilityModalOpen" x-cloak class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-black/85 backdrop-blur-md animate-in fade-in">
    <div class="bg-[#151515] border border-white/10 w-full max-w-2xl rounded-3xl p-6 sm:p-8 relative shadow-2xl space-y-6 max-h-[90vh] flex flex-col">

        {{-- Close Button --}}
        <button
            @click="isAvailabilityModalOpen = false"
            class="absolute top-5 right-5 w-9 h-9 rounded-full bg-white/5 hover:bg-white/10 text-gray-400 hover:text-white flex items-center justify-center transition-colors"
            title="Cerrar"
        >
            <x-lucide-x class="w-5 h-5" />
        </button>

        {{-- Modal Header --}}
        <div class="flex items-center space-x-3.5 pr-8">
            <div class="w-12 h-12 rounded-2xl bg-[#ff6b00]/20 flex items-center justify-center text-[#ff6b00] flex-shrink-0">
                <x-lucide-store class="w-6 h-6" />
            </div>
            <div>
                <h2 class="text-xl sm:text-2xl font-black text-white">
                    Gestión de Disponibilidad
                </h2>
                <p class="text-xs text-gray-400 mt-0.5">
                    Controla si <strong class="text-white">{{ $business->name }}</strong> y sus productos están disponibles hoy
                </p>
            </div>
        </div>

        <div class="overflow-y-auto space-y-6 flex-1 pr-1">
            {{-- Section 1: Business Availability --}}
            <div :class="isOpen ? 'bg-green-950/20 border-green-500/30' : 'bg-red-950/25 border-red-500/30'" class="p-5 rounded-3xl border transition-all">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center space-x-2">
                            <span :class="isOpen ? 'bg-green-400 animate-pulse' : 'bg-red-500'" class="w-3 h-3 rounded-full"></span>
                            <span class="text-sm font-black uppercase tracking-wider text-white" x-text="isOpen ? 'Negocio Abierto y Atendiendo Hoy' : 'Negocio No Disponible / Cerrado Hoy'"></span>
                        </div>
                        <p class="text-xs text-gray-300 mt-1" x-text="isOpen
                            ? 'Los clientes y el chatbot pueden consultar y cerrar pedidos normalmente.'
                            : 'Los clientes verán tu negocio como &quot;No disponible hoy&quot; y los pedidos quedarán pausados.'"></p>
                    </div>

                    <button
                        type="button"
                        @click="toggleBusiness()"
                        :class="isOpen ? 'bg-red-500 hover:bg-red-600 text-white shadow-red-500/20' : 'bg-green-500 hover:bg-green-600 text-white shadow-green-500/20'"
                        class="px-5 py-2.5 rounded-2xl font-black text-xs transition-all flex items-center gap-2 flex-shrink-0 shadow-lg"
                    >
                        <x-lucide-power class="w-4 h-4" />
                        <span x-text="isOpen ? 'Pausar / Cerrar Hoy' : 'Abrir y Atender Hoy'"></span>
                    </button>
                </div>

                {{-- Custom Note/Message for Customers --}}
                <form @submit.prevent="saveNote()" class="mt-4 pt-4 border-t border-white/10 flex flex-col sm:flex-row gap-2">
                    <input
                        type="text"
                        x-model="noteDraft"
                        placeholder="Mensaje o motivo (ej. 'Hoy cerrado por mantenimiento, volvemos mañana')"
                        class="flex-1 bg-[#1a1a1e] border border-white/10 rounded-xl px-3 py-2 text-xs text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00]"
                    />
                    <button
                        type="submit"
                        class="px-4 py-2 bg-white/10 hover:bg-white/20 text-gray-200 text-xs font-bold rounded-xl transition-colors whitespace-nowrap"
                        x-text="savedNote ? '✓ Guardado' : 'Guardar Aviso'"
                    ></button>
                </form>
            </div>

            {{-- Section 2: Products & Dishes Availability --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-black text-white uppercase tracking-wider flex items-center gap-2">
                            <x-lucide-package class="w-4 h-4 text-[#ff6b00]" />
                            Disponibilidad de Platos y Artículos
                        </h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Marca qué productos se agotaron para que los clientes y el chatbot no los ordenen
                        </p>
                    </div>
                    <span class="text-xs text-gray-400 font-mono">
                        {{ $business->products->count() }} items
                    </span>
                </div>

                <div class="space-y-2.5">
                    @foreach ($business->products as $prod)
                        <div
                            :class="productAvailability[{{ $prod->id }}] ? 'bg-[#1a1a1e] border-white/5 hover:border-white/15' : 'bg-red-950/20 border-red-500/20 opacity-90'"
                            class="p-3.5 rounded-2xl border transition-all flex items-center justify-between gap-3"
                        >
                            <div class="flex items-center space-x-3 min-w-0">
                                <img loading="lazy" decoding="async"
                                    src="{{ $prod->image }}"
                                    alt="{{ $prod->name }}"
                                    onerror="this.src='https://picsum.photos/seed/{{ $prod->id }}/80/80'"
                                    :class="!productAvailability[{{ $prod->id }}] ? 'grayscale-[50%] opacity-60' : ''"
                                    class="w-11 h-11 rounded-xl object-cover border border-white/10 flex-shrink-0"
                                />
                                <div class="min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="font-bold text-white text-xs block truncate">{{ $prod->name }}</span>
                                        <span x-show="!productAvailability[{{ $prod->id }}]" class="text-[10px] font-extrabold bg-red-500/20 text-red-400 border border-red-500/30 px-2 py-0.2 rounded-full uppercase flex-shrink-0">
                                            Agotado
                                        </span>
                                    </div>
                                    <span class="text-xs font-bold text-[#ffcc00] block mt-0.5">
                                        ${{ number_format($prod->price, 0, ',', '.') }} COP
                                        <span class="text-[10px] font-normal text-gray-400 ml-1">/ {{ $prod->unit ?? 'unidad' }}</span>
                                    </span>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="toggleProduct({{ $prod->id }}, @js(route('provider.products.update', [$business, $prod])))"
                                :class="productAvailability[{{ $prod->id }}]
                                    ? 'bg-green-500/20 hover:bg-green-500/30 text-green-400 border border-green-500/30'
                                    : 'bg-red-500 hover:bg-red-600 text-white shadow-md shadow-red-500/20'"
                                class="px-3.5 py-1.5 rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 flex-shrink-0"
                            >
                                <template x-if="productAvailability[{{ $prod->id }}]">
                                    <span class="contents">
                                        <x-lucide-check-circle-2 class="w-3.5 h-3.5" />
                                        <span>Disponible</span>
                                    </span>
                                </template>
                                <template x-if="!productAvailability[{{ $prod->id }}]">
                                    <span class="contents">
                                        <x-lucide-x-circle class="w-3.5 h-3.5" />
                                        <span>Agotado</span>
                                    </span>
                                </template>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="pt-3 border-t border-white/10 flex justify-end">
            <button
                type="button"
                @click="isAvailabilityModalOpen = false"
                class="px-6 py-2.5 bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:opacity-95 text-white font-extrabold text-xs rounded-xl shadow-lg shadow-[#ff6b00]/25 transition-all"
            >
                Listo / Guardar Cambios
            </button>
        </div>

    </div>
</div>
