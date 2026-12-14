{{-- Vista previa para el dueño de negocio: la portada o su perfil tal como los ve un cliente --}}
@props(['business' => null])
@php
    $pages = ['home' => route('home', ['vista_previa' => 1])];
    if ($business) {
        $pages['profile'] = route('provider.show', ['business' => $business, 'vista_previa' => 1]);
    }
@endphp
<div x-data="{ open: false, device: window.innerWidth < 768 ? 'phone' : 'desktop', loaded: false, page: @js($business && request()->routeIs('provider.show') ? 'profile' : 'home'), pages: @js($pages) }"
     @open-client-preview.window="open = true; document.documentElement.classList.add('overflow-hidden')"
     @keydown.escape.window="if (open) { open = false; document.documentElement.classList.remove('overflow-hidden') }">
    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[200] flex flex-col bg-[#000000]/80 backdrop-blur-sm p-2 sm:p-5">
            <div class="mx-auto flex h-full w-full max-w-7xl flex-col overflow-hidden rounded-3xl border border-white/10 bg-surface shadow-2xl">
                {{-- Barra superior --}}
                <div class="flex flex-wrap items-center gap-3 border-b border-white/10 px-4 py-3 sm:px-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand text-[#ffffff]"><x-lucide-monitor-smartphone class="h-5 w-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-extrabold text-white sm:text-base" x-text="page === 'home' ? 'Así ven los clientes la página de inicio' : 'Así ven los clientes tu negocio'"></p>
                        <p class="hidden text-xs text-zinc-400 sm:block">Es una vista previa: los clientes no ven tus botones de administración.</p>
                    </div>
                    @if ($business)
                        <div class="flex rounded-xl border border-white/10 bg-raised p-1">
                            <button type="button" @click="page = 'home'; loaded = false" :class="page === 'home' ? 'bg-brand text-[#ffffff]' : 'text-zinc-400 hover:text-white'" class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold">
                                <x-lucide-house class="h-4 w-4" /> <span class="hidden sm:inline">Inicio</span>
                            </button>
                            <button type="button" @click="page = 'profile'; loaded = false" :class="page === 'profile' ? 'bg-brand text-[#ffffff]' : 'text-zinc-400 hover:text-white'" class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold">
                                <x-lucide-store class="h-4 w-4" /> <span class="hidden sm:inline">Mi negocio</span>
                            </button>
                        </div>
                    @endif
                    <div class="flex rounded-xl border border-white/10 bg-raised p-1">
                        <button type="button" @click="device = 'phone'" :class="device === 'phone' ? 'bg-brand text-[#ffffff]' : 'text-zinc-400 hover:text-white'" class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold">
                            <x-lucide-smartphone class="h-4 w-4" /> <span class="hidden sm:inline">Celular</span>
                        </button>
                        <button type="button" @click="device = 'desktop'" :class="device === 'desktop' ? 'bg-brand text-[#ffffff]' : 'text-zinc-400 hover:text-white'" class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold">
                            <x-lucide-monitor class="h-4 w-4" /> <span class="hidden sm:inline">Computador</span>
                        </button>
                    </div>
                    <button type="button" @click="$refs.frame.src = $refs.frame.src" class="hidden h-9 w-9 items-center justify-center rounded-xl border border-white/10 bg-raised text-zinc-400 hover:text-white sm:flex" title="Recargar">
                        <x-lucide-rotate-cw class="h-4 w-4" />
                    </button>
                    <button type="button" @click="open = false; document.documentElement.classList.remove('overflow-hidden')" class="flex h-9 w-9 items-center justify-center rounded-xl border border-white/10 bg-raised text-zinc-400 hover:text-white" title="Cerrar">
                        <x-lucide-x class="h-5 w-5" />
                    </button>
                </div>

                {{-- Pantalla --}}
                <div class="relative flex flex-1 items-stretch justify-center overflow-hidden bg-canvas p-0 sm:p-4">
                    <div :class="device === 'phone' ? 'w-[390px] max-w-full rounded-[2rem] border-[10px] border-[#1f1f1f] shadow-2xl' : 'w-full rounded-2xl border border-white/10'" class="relative h-full overflow-hidden bg-canvas transition-all duration-300">
                        <div x-show="!loaded" class="absolute inset-0 flex items-center justify-center">
                            <div class="h-8 w-8 animate-spin rounded-full border-4 border-white/10 border-t-primary"></div>
                        </div>
                        {{-- Se carga solo al abrir la vista previa --}}
                        <iframe x-ref="frame" :src="open || loaded ? pages[page] : null" @load="loaded = true"
                            title="Vista previa de la página de inicio" class="h-full w-full border-0"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
