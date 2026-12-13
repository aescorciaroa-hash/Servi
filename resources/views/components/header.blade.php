@php
    $user = auth()->user();
    $role = $user?->roleName();
    $providerBusiness = $role === 'provider' ? $user->businesses()->orderBy('id')->first() : null;
    $links = [
        ['Inicio', route('home'), request()->routeIs('home')],
        ['Directorio', route('home').'#directorio', false],
        ['Turismo', route('tourism.index'), request()->routeIs('tourism.index')],
        ['Clasificados', route('classifieds.index'), request()->routeIs('classifieds.index')],
    ];
@endphp

<div class="contents" x-data="siteHeader" @keydown.escape.window="mobileMenuOpen = false; showLocationSelector = false">
    <header class="sg-header" @click.outside="mobileMenuOpen = false">
        <div class="sg-bar">
            <a href="{{ route('home') }}"><x-servigo-logo class="size-12 sm:size-16" /></a>
            <nav aria-label="Principal" class="sg-links">
                @foreach ($links as [$label, $url, $active])
                    <a href="{{ $url }}" @if ($active) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="sg-actions">
                @guest
                    <a href="{{ route('login') }}" class="sg-login">Ingresar</a>
                @else
                    <button type="button" class="sg-login" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen">{{ $user->name ?: 'Mi cuenta' }}</button>
                @endguest
                <button type="button" class="sg-menu-button" @click="mobileMenuOpen = !mobileMenuOpen" aria-controls="sg-menu" :aria-expanded="mobileMenuOpen" aria-label="Menú">
                    <x-lucide-menu x-show="!mobileMenuOpen" />
                    <x-lucide-x x-show="mobileMenuOpen" x-cloak />
                </button>
            </div>
            <div id="sg-menu" class="sg-menu" x-show="mobileMenuOpen" x-cloak>
                <form @submit.prevent="mobileMenuOpen = false; search()" class="sg-search">
                    <input type="search" aria-label="Buscar en el directorio" placeholder="Buscar negocios" x-model="$store.directory.searchQuery">
                    <button aria-label="Buscar"><x-lucide-search /></button>
                </form>
                <nav aria-label="Explorar" @click="mobileMenuOpen = false">
                    @foreach ($links as [$label, $url])
                        <a href="{{ $url }}">{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('map') }}">Mapa</a>
                    <a href="{{ route('home', ['favoritos' => 1]) }}#directorio">Favoritos</a>
                    <a href="{{ route('jobs.index') }}">Empleos</a>
                    <a href="{{ route('advertise') }}">Anúnciate</a>
                </nav>
                <div class="flex items-center justify-between border-y border-white/10 py-2">
                    <button class="flex gap-2 items-center" @click="showLocationSelector = true; mobileMenuOpen = false"><x-lucide-map-pin class="size-4" /> Yaguará</button>
                    <x-theme-toggle class="size-10" />
                </div>
                @if (request()->routeIs('home') && !in_array($role, ['admin', 'provider']))
                    <button class="flex items-center gap-2 py-3" @click="mobileMenuOpen = false; $store.chat.open(null)">
                        <x-lucide-bot class="size-5" /> Asistente Servi-Go
                    </button>
                @endif
                @auth
                    <p class="mt-3 font-bold truncate">{{ $user->name }}</p>
                    @if ($role === 'provider')
                        <a href="{{ $providerBusiness ? route('provider.show', $providerBusiness) : route('business.register') }}">Mi Dashboard</a>
                    @endif
                    @if ($role === 'admin')
                        <a href="{{ route('admin.dashboard') }}">Panel Admin</a>
                    @else
                        <a href="{{ route('wallet.index') }}">Mi saldo · ${{ number_format($user->balance, 0, ',', '.') }}</a>
                    @endif
                    <button type="submit" form="logout-form" class="text-red-400 py-2">Cerrar Sesión</button>
                @else
                    <a href="{{ route('login') }}">Ingresar</a>
                @endauth
            </div>
        </div>
    </header>

    <nav class="sg-bottom" aria-label="Navegación móvil">
        <a href="{{ route('home') }}" @if(request()->routeIs('home') && !request()->boolean('favoritos')) aria-current="page" @endif><x-lucide-house />Inicio</a>
        <a href="{{ route('map') }}" @if(request()->routeIs('map')) aria-current="page" @endif><x-lucide-map />Mapa</a>
        <a href="{{ route('home', ['favoritos' => 1]) }}#directorio" @if(request()->boolean('favoritos')) aria-current="page" @endif><x-lucide-heart />Favoritos</a>
        @auth
            <button @click.stop="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen"><x-lucide-user />Perfil</button>
        @else
            <a href="{{ route('login') }}"><x-lucide-user />Perfil</a>
        @endauth
    </nav>
    <template x-if="showLocationSelector">
        <x-location-selector />
    </template>
</div>
