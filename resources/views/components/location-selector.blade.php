{{-- Selector de municipio (usa el estado del header: showLocationSelector) --}}
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" x-data="locationSelector">
    <div class="bg-white keep-colors rounded-2xl shadow-xl w-full max-w-md overflow-hidden animate-in fade-in zoom-in duration-200">
        <div class="flex justify-between items-center p-4 border-b border-gray-100">
            <h2 class="text-xl font-bold text-gray-800">Seleccionar Ubicación</h2>
            <button @click="showLocationSelector = false" class="p-1 text-gray-400 hover:text-gray-600 rounded-full hover:bg-gray-100 transition-colors">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        <div class="p-4 border-b border-gray-100">
            <button
                @click="useGps()"
                :disabled="isLocating"
                class="w-full flex items-center justify-center space-x-2 bg-orange-50 hover:bg-orange-100 text-primary py-3 rounded-xl transition-colors font-medium disabled:opacity-70"
            >
                <div x-show="isLocating" class="animate-spin rounded-full h-5 w-5 border-b-2 border-primary"></div>
                <x-lucide-navigation class="w-5 h-5" x-show="!isLocating" />
                <span x-text="isLocating ? 'Detectando ubicación...' : 'Usar mi ubicación GPS actual'"></span>
            </button>
        </div>

        <div class="p-4">
            <div class="relative mb-4">
                <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input
                    type="text"
                    placeholder="Buscar municipio..."
                    x-model="filter"
                    class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                />
            </div>

            <div class="max-h-64 overflow-y-auto space-y-1">
                <template x-for="mun in filtered" :key="mun">
                    <button
                        @click="select(mun)"
                        :class="$store.directory.location === mun ? 'bg-primary/10 text-primary font-medium' : 'hover:bg-gray-50 text-gray-700'"
                        class="w-full flex items-center px-4 py-3 rounded-lg transition-colors"
                    >
                        <x-lucide-map-pin class="w-4 h-4 mr-3" x-bind:class="$store.directory.location === mun ? 'text-primary' : 'text-gray-400'" />
                        <span x-text="mun"></span>
                    </button>
                </template>

                <p x-show="filtered.length === 0" class="text-center text-gray-500 py-4">No se encontraron municipios</p>
            </div>
        </div>
    </div>
</div>
