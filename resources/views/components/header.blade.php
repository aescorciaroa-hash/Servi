@php
    $user = auth()->user();
    $role = $user?->roleName() ?? 'guest';
    $isAdmin = $role === 'admin';
    // Vista previa del dueño de negocio: la portada como la ve un visitante (sin sesión)
    $preview = request()->boolean('vista_previa');
    if ($preview) {
        $user = null;
        $role = 'guest';
        $isAdmin = false;
    }
    $providerBusiness = $role === 'provider' ? $user->businesses()->orderBy('id')->first() : null;
    // Dueño de negocio: sin buscador ni selector de ubicación (son herramientas para buscar negocios, no para administrarlo)
    // Modo cliente: el dueño navega con su misma cuenta como un cliente normal (ve todo lo del cliente)
    $clientMode = $role === 'provider' && \App\Http\Controllers\ClientModeController::active(request());
    $ownerMode = $role === 'provider' && ! $clientMode;
    $ownerBtn = 'flex items-center gap-2 h-10 px-3 xl:px-4 rounded-full bg-raised border border-white/[0.1] hover:bg-field hover:border-white/20 text-sm font-semibold text-zinc-300 hover:text-white transition-all duration-200';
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
    <header class="sticky top-0 z-50 px-3 sm:px-6 lg:px-8 pt-3 sm:pt-4" @scroll.window.passive="scrolled = window.scrollY > 8" @keydown.escape.window="closeMenus()">
        <div
            class="max-w-screen-2xl mx-auto px-3 sm:px-5 rounded-[1.75rem] border border-white/[0.08] bg-surface/80 backdrop-blur-xl transition-shadow duration-300"
            x-bind:class="scrolled ? 'shadow-[0_12px_40px_-12px_rgba(0,0,0,0.45)]' : 'shadow-[0_8px_30px_-16px_rgba(0,0,0,0.3)]'"
        >
            <div class="flex items-center justify-between h-[72px] sm:h-20">

                {{-- Logo (solo identidad; no lleva a ninguna parte) --}}
                <div class="shrink-0 select-none">
                    <x-servigo-logo class="h-[60px] sm:h-[68px] w-auto" />
                </div>

                {{-- Search Bar - Desktop --}}
                @if ($ownerMode)
                    <div class="flex-1"></div>
                @else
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

                    </form>
                @endif

                {{-- Right Actions --}}
                <div class="flex items-center space-x-2 sm:space-x-3">

                    {{-- Location Button --}}
                    @unless ($ownerMode)
                        <button
                            @click="showLocationSelector = true"
                            class="hidden sm:flex items-center space-x-2 text-sm font-semibold text-white bg-raised hover:bg-field px-4 py-2 rounded-full border border-white/[0.1] hover:border-white/20 transition-all duration-200"
                        >
                            <x-lucide-map-pin class="tone-green w-4 h-4 text-primary" />
                            <span class="max-w-[100px] truncate" x-text="$store.directory.location"></span>
                            <x-lucide-chevron-down class="w-4 h-4 text-zinc-400" />
                        </button>
                    @endunless

                    {{-- Ir al inicio (clientes y admin) o ver la portada como cliente (dueños de negocio) --}}
                    @if ($ownerMode)
                        <button type="button" x-show="window.self === window.top" @click="$dispatch('open-client-preview')" title="Ver la página de inicio como la ven los clientes"
                            class="flex items-center gap-2 h-10 px-3 lg:px-4 rounded-full bg-brand/10 border border-primary/30 text-primary hover:bg-brand/20 text-sm font-bold transition-all duration-200">
                            <x-lucide-monitor-smartphone class="w-4 h-4" />
                            <span class="hidden lg:inline">Vista del cliente</span>
                        </button>
                    @elseif (! request()->routeIs('home'))
                        <a href="{{ route('home') }}" title="Ir a la página de inicio"
                            class="flex items-center gap-2 h-10 px-3 lg:px-4 rounded-full bg-raised border border-white/[0.1] hover:bg-field hover:border-white/20 text-sm font-semibold text-zinc-300 hover:text-white transition-all duration-200">
                            <x-lucide-house class="w-4 h-4" />
                            <span class="hidden lg:inline">{{ $isAdmin ? 'Ver inicio' : 'Inicio' }}</span>
                        </a>
                    @endif

                    {{-- Modo claro / oscuro --}}
                    <x-theme-toggle class="w-10 h-10" />

                    {{-- Explorar: directorio, turismo, clasificados, empleos y anúnciate (no en modo dueño) --}}
                    @unless ($ownerMode)
                    <div class="relative hidden md:block">
                        <button
                            @click="showExplore = !showExplore"
                            :class="showExplore ? 'border-primary/40 text-primary' : 'text-zinc-300'"
                            class="flex items-center gap-2 h-10 px-4 rounded-full bg-raised border border-white/[0.1] hover:bg-field hover:border-white/20 text-sm font-semibold transition-all duration-200"
                        >
                            <x-lucide-compass class="w-4 h-4" />
                            <span class="hidden lg:inline">Explorar</span>
                        </button>
                    </div>
                    @endunless

                    {{-- Auth Section --}}
                    @if ($user)
                        {{-- Modo dueño: las acciones de la cuenta van directo en la barra (en celular siguen en el menú) --}}
                        @if ($ownerMode)
                            <div class="hidden md:flex items-center gap-2 sm:gap-3">
                                <a href="{{ $providerBusiness ? route('provider.show', $providerBusiness) : route('business.register') }}" title="Mi Dashboard" class="{{ $ownerBtn }}">
                                    <x-lucide-store class="h-4 w-4 text-primary" /> <span class="hidden xl:inline">Mi Dashboard</span>
                                </a>
                                <form method="POST" action="{{ route('client-mode.enter') }}">
                                    @csrf
                                    <button type="submit" title="Entrar como cliente: usa tu misma cuenta para buscar, opinar y escribir a otros negocios" class="{{ $ownerBtn }}">
                                        <x-lucide-shopping-bag class="h-4 w-4 text-sky-400" /> <span class="hidden xl:inline">Entrar como cliente</span>
                                    </button>
                                </form>
                                <a href="{{ route('wallet.index') }}" title="Mi saldo" class="{{ $ownerBtn }}">
                                    <x-lucide-wallet class="h-4 w-4 text-emerald-400" /> <span class="hidden xl:inline">Mi saldo</span>
                                    <span class="text-xs font-bold text-emerald-400">${{ number_format($user->balance, 0, ',', '.') }}</span>
                                </a>
                                <button type="submit" form="logout-form" title="Cerrar sesión" class="flex items-center gap-2 h-10 px-3 xl:px-4 rounded-full border border-red-500/20 text-sm font-semibold text-red-400 hover:bg-red-500/[0.08] hover:text-red-300 transition-all duration-200">
                                    <x-lucide-log-in class="h-4 w-4 rotate-180" /> <span class="hidden xl:inline">Cerrar sesión</span>
                                </button>
                            </div>
                        @endif
                        <div class="relative {{ $ownerMode ? 'md:hidden' : '' }}">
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
                    @endif

                    {{-- Mobile Menu Toggle (en modo dueño no hay nada que buscar ni explorar) --}}
                    @unless ($ownerMode)
                    <button
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="md:hidden flex items-center justify-center w-9 h-9 rounded-full bg-white/[0.08] border border-white/[0.15] text-zinc-300 hover:text-white hover:bg-white/[0.15] transition-all duration-200"
                    >
                        <x-lucide-x class="w-4 h-4" x-show="mobileMenuOpen" />
                        <x-lucide-menu class="w-4 h-4" x-show="!mobileMenuOpen" />
                    </button>
                    @endunless
                </div>
            </div>

            {{-- Mobile Search + Location --}}
                <div x-show="mobileMenuOpen" class="md:hidden pb-4 pt-2 space-y-3 border-t border-white/[0.08] animate-in slide-in-from-top-2 duration-200">
                    @unless ($ownerMode)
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
                    @endunless
                    <nav class="grid grid-cols-2 gap-2">
                        @foreach ($exploreLinks as $link)
                            <a href="{{ $link['url'] }}" class="flex items-center gap-2 px-3 py-2.5 rounded-2xl bg-white/[0.04] border border-white/[0.08] text-sm font-semibold text-zinc-300 hover:text-white">
                                <x-dynamic-component :component="$link['icon']" class="{{ $link['tone'] }} w-4 h-4 text-primary" />
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>
            {{-- Menús del header: se abren dentro de la barra (la barra crece) para no tapar el banner --}}
            <div x-show="showFilterDropdown || showExplore || showUserMenu" x-cloak x-transition.opacity.duration.150ms class="border-t border-white/[0.08] py-3">

                {{-- Filtro del directorio --}}
                <div x-show="showFilterDropdown" class="flex flex-wrap items-center gap-2">
                    <span class="mr-1 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-zinc-400">
                        <x-lucide-sliders-horizontal class="h-4 w-4 text-primary" /> Mostrar
                    </span>
                    <button
                        type="button"
                        @click="$store.directory.businessType = 'all'"
                        :class="$store.directory.businessType === 'all' || !$store.directory.businessType ? 'bg-brand text-white border-transparent' : 'bg-raised text-zinc-300 border-white/5 hover:bg-field hover:text-white'"
                        class="rounded-full border px-4 py-1.5 text-xs font-bold transition-all"
                    >Todos</button>
                    <button
                        type="button"
                        @click="$store.directory.businessType = 'services'"
                        :class="$store.directory.businessType === 'services' || $store.directory.businessType === 'service' ? 'bg-brand text-white border-transparent' : 'bg-raised text-zinc-300 border-white/5 hover:bg-field hover:text-white'"
                        class="flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-xs font-bold transition-all"
                    ><x-lucide-wrench class="h-3.5 w-3.5" /> Servicios</button>
                    <button
                        type="button"
                        @click="$store.directory.businessType = 'commerce'"
                        :class="$store.directory.businessType === 'commerce' || $store.directory.businessType === 'comercios' ? 'bg-brand text-white border-transparent' : 'bg-raised text-zinc-300 border-white/5 hover:bg-field hover:text-white'"
                        class="flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-xs font-bold transition-all"
                    ><x-lucide-store class="h-3.5 w-3.5" /> Comercios</button>
                    <button
                        type="button"
                        x-show="isFilterActive"
                        @click="$store.directory.businessType = 'all'; $store.directory.selectedCategory = null"
                        class="flex items-center gap-1 px-2 text-xs font-semibold text-zinc-400 transition-colors hover:text-white"
                    ><x-lucide-rotate-ccw class="h-3 w-3" /> Quitar filtro</button>
                    <button
                        type="button"
                        @click="showFilterDropdown = false; search()"
                        class="ml-auto flex items-center gap-1.5 rounded-full bg-brand px-4 py-1.5 text-xs font-bold text-white transition-all hover:bg-brand-deep"
                    >Ver en el directorio <x-lucide-chevron-right class="h-3.5 w-3.5" /></button>
                </div>

                {{-- Explorar --}}
                <nav x-show="showExplore" class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($exploreLinks as $link)
                        <a href="{{ $link['url'] }}" class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-raised">
                            <span class="{{ $link['tone'] }} flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand/10 text-primary">
                                <x-dynamic-component :component="$link['icon']" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-bold leading-tight text-white">{{ $link['label'] }}</span>
                                <span class="block truncate text-xs text-zinc-400">{{ $link['description'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </nav>

                {{-- Cuenta del usuario --}}
                @if ($user)
                    <div x-show="showUserMenu" class="flex flex-wrap items-center justify-end gap-2">
                        @if ($clientMode)
                            <form method="POST" action="{{ route('client-mode.leave') }}">
                                @csrf
                                <button type="submit" class="flex items-center gap-2 rounded-full border border-primary/30 bg-brand/10 px-4 py-1.5 text-sm font-bold text-primary transition-colors hover:bg-brand/20">
                                    <x-lucide-store class="h-4 w-4" /> Volver a mi negocio
                                </button>
                            </form>
                        @elseif ($role === 'provider')
                            <a href="{{ $providerBusiness ? route('provider.show', $providerBusiness) : route('business.register') }}" class="flex items-center gap-2 rounded-full border border-white/[0.08] bg-raised px-4 py-1.5 text-sm font-semibold text-zinc-300 transition-colors hover:bg-field hover:text-white">
                                <x-lucide-store class="h-4 w-4 text-primary" /> Mi Dashboard
                            </a>
                            <form method="POST" action="{{ route('client-mode.enter') }}">
                                @csrf
                                <button type="submit" title="Usa tu misma cuenta para buscar, opinar y escribir a otros negocios" class="flex items-center gap-2 rounded-full border border-white/[0.08] bg-raised px-4 py-1.5 text-sm font-semibold text-zinc-300 transition-colors hover:bg-field hover:text-white">
                                    <x-lucide-shopping-bag class="h-4 w-4 text-sky-400" /> Entrar como cliente
                                </button>
                            </form>
                        @endif
                        @unless ($isAdmin)
                            <a href="{{ route('wallet.index') }}" class="flex items-center gap-2 rounded-full border border-white/[0.08] bg-raised px-4 py-1.5 text-sm font-semibold text-zinc-300 transition-colors hover:bg-field hover:text-white">
                                <x-lucide-wallet class="h-4 w-4 text-emerald-400" /> Mi saldo
                                <span class="text-xs font-bold text-emerald-400">${{ number_format($user->balance, 0, ',', '.') }}</span>
                            </a>
                        @endunless
                        @if ($role === 'admin')
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 rounded-full border border-white/[0.08] bg-raised px-4 py-1.5 text-sm font-semibold text-zinc-300 transition-colors hover:bg-field hover:text-white">
                                <x-lucide-shield-check class="h-4 w-4 text-emerald-400" /> Panel Admin
                            </a>
                        @endif
                        <button type="submit" form="logout-form" class="flex items-center gap-2 rounded-full border border-red-500/20 px-4 py-1.5 text-sm font-semibold text-red-400 transition-colors hover:bg-red-500/[0.08] hover:text-red-300">
                            <x-lucide-log-in class="h-4 w-4 rotate-180" /> Cerrar sesión
                        </button>
                    </div>
                @endif
            </div>

        </div>
    </header>

    @if ($ownerMode)
        <x-client-preview-modal :business="$providerBusiness" />
    @endif

    {{-- Aviso fijo mientras el dueño navega como cliente --}}
    @if ($clientMode)
        <div class="fixed inset-x-0 bottom-4 z-40 flex justify-center px-4 pointer-events-none">
            <div class="pointer-events-auto flex items-center gap-3 rounded-full border border-primary/30 bg-surface/95 py-1.5 pl-4 pr-1.5 text-sm shadow-xl backdrop-blur">
                <x-lucide-shopping-bag class="h-4 w-4 shrink-0 text-primary" />
                <span class="font-semibold text-zinc-200">Estás navegando como cliente</span>
                <form method="POST" action="{{ route('client-mode.leave') }}">
                    @csrf
                    <button type="submit" class="rounded-full bg-primary px-3 py-1.5 text-xs font-bold text-[#ffffff] hover:opacity-90">Volver a mi negocio</button>
                </form>
            </div>
        </div>
    @endif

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
