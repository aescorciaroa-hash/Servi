@php
    $user = auth()->user();
    $role = $user?->roleName() ?? 'guest';
    $isAdmin = $role === 'admin';
    $providerBusiness = $role === 'provider' ? $user->businesses()->orderBy('id')->first() : null;
    $exploreLinks = [
        ['label' => 'Directorio', 'description' => 'Negocios y servicios', 'icon' => 'lucide-store', 'tone' => 'tone-amber', 'url' => route('home').'#directorio'],
        ['label' => 'Guía turística', 'description' => 'Hoteles, comida y eventos', 'icon' => 'lucide-palmtree', 'tone' => 'tone-green', 'url' => route('tourism.index')],
        ['label' => 'Clasificados', 'description' => 'Compra, vende o arrienda', 'icon' => 'lucide-tag', 'tone' => 'tone-coral', 'url' => route('classifieds.index')],
        ['label' => 'Empleos', 'description' => 'Vacantes en el pueblo', 'icon' => 'lucide-briefcase', 'tone' => 'tone-violet', 'url' => route('jobs.index')],
        ['label' => 'Anúnciate', 'description' => 'Que más gente te encuentre', 'icon' => 'lucide-megaphone', 'tone' => 'tone-coral', 'url' => route('advertise')],
    ];
@endphp

{{-- "contents" evita que el contenedor de Alpine rompa el header sticky (flotante) --}}
<div class="contents" x-data="siteHeader">
    {{-- Navbar flotante: barra redondeada separada de los bordes que acompaña el scroll --}}
    <header class="sticky top-0 z-50 px-3 sm:px-6 lg:px-8 pt-3 sm:pt-4" @scroll.window.passive="scrolled = window.scrollY > 8; if (window.scrollY > 120) closeMenus()" @keydown.escape.window="closeMenus()">
        <div
            class="max-w-screen-2xl mx-auto px-3 sm:px-5 rounded-[1.75rem] border border-white/[0.08] bg-surface/80 backdrop-blur-xl transition-shadow duration-300"
            x-bind:class="scrolled ? 'shadow-[0_12px_40px_-12px_rgba(0,0,0,0.45)]' : 'shadow-[0_8px_30px_-16px_rgba(0,0,0,0.3)]'"
        >
            <div class="flex items-center justify-between h-[72px] sm:h-20">

                {{-- Logo --}}
                <a href="{{ route('home') }}" class="shrink-0 focus:outline-none">
                    <x-servigo-logo class="h-[60px] sm:h-[68px] w-auto" />
                </a>

                {{-- Search Bar - Desktop --}}
                    <form x-on:submit.prevent="search()" class="hidden md:flex flex-1 max-w-2xl mx-8 relative">
                        <div class="relative w-full group flex items-center">
                            <x-lucide-search class="absolute left-4 w-4 h-4 text-zinc-400 group-focus-within:text-primary transition-colors duration-200 pointer-events-none" />
                            <input
                                type="text"
                                x-model="$store.directory.searchQuery"
                                placeholder="¿Qué servicio o negocio estás buscando en Yaguará?"
                                class="w-full bg-raised/90 border border-white/[0.1] rounded-full pl-11 pr-11 py-2.5 text-sm text-white placeholder-zinc-400 focus:outline-none focus:border-primary/60 focus:ring-1 focus:ring-primary/30 hover:border-white/20 transition-all duration-200"
                            />
                            <button
                                type="button"
                                @click="showFilterDropdown = !showFilterDropdown"
                                :class="showFilterDropdown || isFilterActive ? 'text-primary bg-brand/10' : 'text-zinc-400 hover:text-white'"
                                class="absolute right-3.5 p-1 rounded-full transition-colors"
                                title="Filtros de Servicios y Comercios"
                            >
                                <x-lucide-sliders-horizontal class="w-4 h-4" />
                                <span x-show="isFilterActive" class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-brand ring-2 ring-raised animate-pulse"></span>
                            </button>
                        </div>

                        {{-- Filter Popover Dropdown --}}
                        <div x-show="showFilterDropdown" class="absolute right-0 top-full mt-2 w-84 bg-surface border border-white/15 rounded-2xl shadow-2xl p-4 z-50 animate-in fade-in zoom-in-95 duration-150 text-left">
                            <div class="flex items-center justify-between pb-2 mb-3 border-b border-white/10">
                                <div class="flex items-center gap-2">
                                    <x-lucide-sliders-horizontal class="w-4 h-4 text-primary" />
                                    <span class="font-bold text-sm text-white">Filtrar Directorio</span>
                                </div>
                                <button
                                    type="button"
                                    x-show="isFilterActive"
                                    @click="$store.directory.businessType = 'all'; $store.directory.selectedCategory = null"
                                    class="text-[11px] text-zinc-400 hover:text-white flex items-center gap-1 font-semibold transition-colors"
                                >
                                    <x-lucide-rotate-ccw class="w-3 h-3" /> Restablecer
                                </button>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider block mb-2">
                                        Tipo de negocio / categoría
                                    </label>
                                    <div class="grid grid-cols-3 gap-2">
                                        <button
                                            type="button"
                                            @click="$store.directory.businessType = 'all'"
                                            :class="$store.directory.businessType === 'all' || !$store.directory.businessType
                                                ? 'bg-gradient-to-r from-brand to-brand-deep text-white border-transparent shadow-[0_2px_10px_rgba(0,82,204,0.3)]'
                                                : 'bg-raised text-zinc-300 border-white/5 hover:bg-field hover:text-white'"
                                            class="px-2 py-2 rounded-xl text-xs font-bold transition-all flex flex-col items-center justify-center gap-1 border"
                                        >
                                            <span>Todos</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="$store.directory.businessType = 'services'"
                                            :class="$store.directory.businessType === 'services' || $store.directory.businessType === 'service'
                                                ? 'bg-gradient-to-r from-ocean to-teal-700 text-white border-transparent shadow-[0_2px_10px_rgba(37,99,235,0.3)]'
                                                : 'bg-raised text-zinc-300 border-white/5 hover:bg-field hover:text-white'"
                                            class="px-2 py-2 rounded-xl text-xs font-bold transition-all flex flex-col items-center justify-center gap-1 border"
                                        >
                                            <div class="flex items-center gap-1">
                                                <x-lucide-wrench class="w-3 h-3 text-blue-300" />
                                                <span>Servicios</span>
                                            </div>
                                        </button>
                                        <button
                                            type="button"
                                            @click="$store.directory.businessType = 'commerce'"
                                            :class="$store.directory.businessType === 'commerce' || $store.directory.businessType === 'comercios'
                                                ? 'bg-gradient-to-r from-amber-800 to-amber-700 text-white border-transparent shadow-[0_2px_10px_rgba(255,191,50,0.3)]'
                                                : 'bg-raised text-zinc-300 border-white/5 hover:bg-field hover:text-white'"
                                            class="px-2 py-2 rounded-xl text-xs font-bold transition-all flex flex-col items-center justify-center gap-1 border"
                                        >
                                            <div class="flex items-center gap-1">
                                                <x-lucide-store class="w-3 h-3 text-amber-300" />
                                                <span>Comercios</span>
                                            </div>
                                        </button>
                                    </div>
                                </div>

                                <div class="pt-2 border-t border-white/10 flex justify-between items-center">
                                    <button
                                        type="button"
                                        @click="showFilterDropdown = false; search()"
                                        class="w-full bg-brand hover:bg-brand-deep text-white font-bold py-2 rounded-xl text-xs text-center transition-all shadow-[0_2px_10px_rgba(0,82,204,0.3)] flex items-center justify-center gap-1.5"
                                    >
                                        <span>Ver en el Directorio</span>
                                        <x-lucide-chevron-down class="w-3.5 h-3.5 -rotate-90" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>

                {{-- Right Actions --}}
                <div class="flex items-center space-x-2 sm:space-x-3">

                    {{-- Location Button --}}
                        <button
                            @click="showLocationSelector = true"
                            class="hidden sm:flex items-center space-x-2 text-sm font-semibold text-white bg-raised hover:bg-field px-4 py-2 rounded-full border border-white/[0.1] hover:border-white/20 transition-all duration-200"
                        >
                            <x-lucide-map-pin class="tone-green w-4 h-4 text-primary" />
                            <span class="max-w-[100px] truncate" x-text="$store.directory.location"></span>
                            <x-lucide-chevron-down class="w-4 h-4 text-zinc-400" />
                        </button>

                    {{-- Modo claro / oscuro --}}
                    <x-theme-toggle class="w-10 h-10" />

                    {{-- Explorar: directorio, turismo, clasificados, empleos y anúnciate --}}
                    <div class="relative hidden md:block">
                        <button
                            @click="showExplore = !showExplore"
                            :class="showExplore ? 'border-primary/40 text-primary' : 'text-zinc-300'"
                            class="flex items-center gap-2 h-10 px-4 rounded-full bg-raised border border-white/[0.1] hover:bg-field hover:border-white/20 text-sm font-semibold transition-all duration-200"
                        >
                            <x-lucide-compass class="w-4 h-4" />
                            <span class="hidden lg:inline">Explorar</span>
                        </button>
                        <div x-show="showExplore" x-cloak class="absolute right-0 top-full mt-2 w-64 bg-surface border border-white/[0.12] rounded-2xl shadow-2xl p-1.5 z-50">
                            @foreach ($exploreLinks as $link)
                                <a href="{{ $link['url'] }}" class="flex items-center gap-3 px-2.5 py-2 rounded-xl hover:bg-white/[0.06] transition-colors">
                                    <span class="{{ $link['tone'] }} w-8 h-8 shrink-0 rounded-lg bg-brand/10 text-primary flex items-center justify-center">
                                        <x-dynamic-component :component="$link['icon']" class="w-4 h-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold leading-tight text-white">{{ $link['label'] }}</span>
                                        <span class="block truncate text-xs text-zinc-400">{{ $link['description'] }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    {{-- Auth Section --}}
                    @auth
                        <div class="relative">
                            <button
                                @click="showUserMenu = !showUserMenu"
                                class="flex items-center space-x-2 text-sm font-bold text-white bg-white/[0.08] hover:bg-white/[0.15] px-3 py-2 rounded-full border border-white/[0.15] hover:border-primary/30 transition-all duration-200"
                            >
                                <div class="w-6 h-6 rounded-full bg-gradient-to-br from-brand to-brand-deep flex items-center justify-center shadow-[0_2px_8px_rgba(0,82,204,0.3)]">
                                    <x-lucide-user class="w-3.5 h-3.5 text-white" />
                                </div>
                                <span class="hidden sm:block max-w-[100px] truncate">{{ $user->name ?: 'Mi Cuenta' }}</span>
                                <x-lucide-chevron-down class="w-3 h-3 text-zinc-500" />
                            </button>

                            {{-- Dropdown --}}
                            <div x-show="showUserMenu" class="absolute right-0 top-full mt-2 w-52 border border-white/[0.12] rounded-2xl bg-surface shadow-[0_20px_60px_rgba(0,0,0,0.6),0_0_0_1px_rgba(255,255,255,0.06)] light:shadow-[0_20px_50px_rgba(15,31,58,0.15)] overflow-hidden py-2 z-50">
                                @if ($role === 'provider')
                                    <a
                                        href="{{ $providerBusiness ? route('provider.show', $providerBusiness) : route('business.register') }}"
                                        class="flex items-center space-x-3 px-4 py-3 text-sm text-zinc-300 hover:text-white hover:bg-white/[0.07] transition-colors duration-150"
                                    >
                                        <x-lucide-store class="w-4 h-4 text-primary" />
                                        <span class="font-semibold">Mi Dashboard</span>
                                    </a>
                                @endif
                                @unless ($isAdmin)
                                    <a
                                        href="{{ route('wallet.index') }}"
                                        class="flex items-center space-x-3 px-4 py-3 text-sm text-zinc-300 hover:text-white hover:bg-white/[0.07] transition-colors duration-150"
                                    >
                                        <x-lucide-wallet class="w-4 h-4 text-emerald-400" />
                                        <span class="font-semibold">Mi saldo</span>
                                        <span class="ml-auto text-xs font-bold text-emerald-400">${{ number_format($user->balance, 0, ',', '.') }}</span>
                                    </a>
                                @endunless
                                @if ($role === 'admin')
                                    <a
                                        href="{{ route('admin.dashboard') }}"
                                        class="flex items-center space-x-3 px-4 py-3 text-sm text-zinc-300 hover:text-white hover:bg-white/[0.07] transition-colors duration-150"
                                    >
                                        <x-lucide-shield-check class="w-4 h-4 text-emerald-400" />
                                        <span class="font-semibold">Panel Admin</span>
                                    </a>
                                @endif
                                <div class="border-t border-white/[0.07] my-1"></div>
                                <button
                                    type="submit"
                                    form="logout-form"
                                    class="w-full flex items-center space-x-3 px-4 py-3 text-sm text-red-400 hover:text-red-300 hover:bg-red-500/[0.08] transition-colors duration-150"
                                >
                                    <x-lucide-log-in class="w-4 h-4 rotate-180" />
                                    <span class="font-semibold">Cerrar Sesión</span>
                                </button>
                            </div>
                        </div>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="flex items-center space-x-2 text-sm font-bold text-white bg-gradient-to-r from-brand to-brand-deep hover:from-brand-hover hover:to-brand px-5 py-2.5 rounded-full shadow-[0_4px_20px_rgba(0,82,204,0.3)] hover:shadow-[0_4px_25px_rgba(0,82,204,0.45)] transition-all duration-200 hover:scale-105"
                        >
                            <x-lucide-user class="w-4 h-4" />
                            <span class="hidden sm:inline">Iniciar sesión</span>
                            <span class="sm:hidden">Entrar</span>
                        </a>
                    @endauth

                    {{-- Mobile Menu Toggle --}}
                    <button
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="md:hidden flex items-center justify-center w-9 h-9 rounded-full bg-white/[0.08] border border-white/[0.15] text-zinc-300 hover:text-white hover:bg-white/[0.15] transition-all duration-200"
                    >
                        <x-lucide-x class="w-4 h-4" x-show="mobileMenuOpen" />
                        <x-lucide-menu class="w-4 h-4" x-show="!mobileMenuOpen" />
                    </button>
                </div>
            </div>

            {{-- Mobile Search + Location --}}
                <div x-show="mobileMenuOpen" class="md:hidden pb-4 pt-2 space-y-3 border-t border-white/[0.08] animate-in slide-in-from-top-2 duration-200">
                    <form x-on:submit.prevent="search()" class="relative">
                        <x-lucide-search class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-zinc-500" />
                        <input
                            type="text"
                            x-model="$store.directory.searchQuery"
                            placeholder="Buscar negocios, servicios..."
                            class="w-full bg-white/[0.06] border border-white/[0.12] rounded-full pl-11 pr-11 py-2.5 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-primary/50 focus:ring-2 focus:ring-primary/20 shadow-[inset_0_1px_4px_rgba(0,0,0,0.3)]"
                        />
                        <button
                            type="button"
                            @click="showFilterDropdown = !showFilterDropdown"
                            :class="showFilterDropdown || isFilterActive ? 'text-primary bg-brand/10' : 'text-zinc-400 hover:text-white'"
                            class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-full transition-colors"
                            title="Filtros de Servicios y Comercios"
                        >
                            <x-lucide-sliders-horizontal class="w-4 h-4" />
                        </button>
                    </form>
                    <button
                        @click="showLocationSelector = true; mobileMenuOpen = false"
                        class="flex items-center space-x-2 text-sm font-bold text-zinc-300 hover:text-white w-full bg-white/[0.06] px-4 py-2.5 rounded-full border border-white/[0.1] hover:border-white/20 transition-all duration-200"
                    >
                        <x-lucide-map-pin class="tone-green w-4 h-4 text-primary" />
                        <span x-text="$store.directory.location"></span>
                        <x-lucide-chevron-down class="w-3 h-3 ml-auto text-zinc-500" />
                    </button>
                    <nav class="grid grid-cols-2 gap-2">
                        @foreach ($exploreLinks as $link)
                            <a href="{{ $link['url'] }}" class="flex items-center gap-2 px-3 py-2.5 rounded-2xl bg-white/[0.04] border border-white/[0.08] text-sm font-semibold text-zinc-300 hover:text-white">
                                <x-dynamic-component :component="$link['icon']" class="{{ $link['tone'] }} w-4 h-4 text-primary" />
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>
        </div>
    </header>

    {{-- Location Modal --}}
    <template x-if="showLocationSelector">
        <x-location-selector />
    </template>

    {{-- Click-away for filter dropdown --}}
    <div x-show="showFilterDropdown" class="fixed inset-0 z-40" @click="showFilterDropdown = false"></div>

    {{-- Click-away for explore menu --}}
    <div x-show="showExplore" class="fixed inset-0 z-40" @click="showExplore = false"></div>

    {{-- Click-away for user menu --}}
    <div x-show="showUserMenu" class="fixed inset-0 z-40" @click="showUserMenu = false"></div>
</div>
