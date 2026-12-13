<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="antialiased">

        @php
            $navItems = [
                ['label' => 'Dashboard', 'icon' => 'lucide-layout-dashboard', 'tone' => 'tone-teal', 'route' => 'admin.dashboard'],
                ['label' => 'Negocios y sellos', 'icon' => 'lucide-store', 'tone' => 'tone-amber', 'route' => 'admin.negocios'],
                ['label' => 'Recargas', 'icon' => 'lucide-wallet', 'tone' => 'tone-green', 'route' => 'admin.recargas'],
                ['label' => 'Patrocinios', 'icon' => 'lucide-handshake', 'tone' => 'tone-coral', 'route' => 'admin.patrocinios'],
                ['label' => 'Eventos', 'icon' => 'lucide-calendar', 'tone' => 'tone-violet', 'route' => 'admin.eventos'],
                ['label' => 'Usuarios', 'icon' => 'lucide-users', 'tone' => 'tone-teal', 'route' => 'admin.usuarios'],
                ['label' => 'Ingresos', 'icon' => 'lucide-bar-chart-3', 'tone' => 'tone-green', 'route' => 'admin.reportes'],
                ['label' => 'Ajustes', 'icon' => 'lucide-settings', 'tone' => 'tone-violet', 'route' => 'admin.ajustes'],
            ];
        @endphp

        <div class="min-h-screen bg-canvas flex" x-data="{ sidebarOpen: false }">

            {{-- Sidebar - Desktop --}}
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-64 bg-surface border-r border-white/5 transform transition-transform duration-300 lg:translate-x-0 lg:static">

                {{-- Sidebar Header --}}
                <div class="flex items-center justify-between px-6 h-[88px] border-b border-white/5">
                    <a href="{{ route('home') }}" class="flex items-center space-x-3 group">
                        <img loading="lazy" decoding="async"
                            src="/images/servigo-logo.svg?v=vector1"
                            alt="Logo"
                            class="h-[60px] w-auto object-contain drop-shadow-md group-hover:scale-105 transition-all duration-300"
                        />
                        <div class="flex flex-col justify-center">
                            <span class="text-2xl font-black tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-primary to-highlight drop-shadow-md leading-none mb-1">
                                Servi-Go
                            </span>
                            <span class="text-[10px] font-bold text-primary tracking-[0.15em] uppercase leading-none">
                                Admin
                            </span>
                        </div>
                    </a>
                    <button @click="sidebarOpen = false" class="lg:hidden text-gray-400 hover:text-white">
                        <x-lucide-x class="w-5 h-5" />
                    </button>
                </div>

                {{-- Admin Badge --}}
                <div class="px-6 py-4">
                    <div class="flex items-center space-x-2 bg-green-500/10 border border-green-500/20 rounded-xl px-3 py-2">
                        <x-lucide-shield-check class="w-4 h-4 text-green-400" />
                        <span class="text-xs font-bold text-green-400">Super admin</span>
                    </div>
                </div>

                {{-- Navigation --}}
                <nav class="px-4 space-y-1">
                    @foreach ($navItems as $item)
                        @php($isActive = request()->routeIs($item['route']))
                        <a
                            href="{{ route($item['route']) }}"
                            class="{{ $item['tone'] }} flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all group {{ $isActive ? 'bg-brand/10 text-primary' : 'text-gray-500 hover:text-white hover:bg-white/5' }}"
                        >
                            <x-dynamic-component :component="$item['icon']" class="w-4.5 h-4.5 text-primary" />
                            <span>{{ $item['label'] }}</span>
                            @if ($isActive)
                                <x-lucide-chevron-right class="w-3.5 h-3.5 ml-auto" />
                            @endif
                        </a>
                    @endforeach
                </nav>

                {{-- Sidebar Footer --}}
                <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-white/5">
                    <button
                        type="submit"
                        form="logout-form"
                        class="w-full flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-red-400 hover:text-red-300 hover:bg-red-500/10 transition-all"
                    >
                        <x-lucide-log-out class="w-4.5 h-4.5" />
                        <span>Cerrar Sesión</span>
                    </button>
                </div>
            </aside>

            {{-- Mobile Overlay --}}
            <div x-show="sidebarOpen" x-cloak class="fixed inset-0 bg-black/60 z-40 lg:hidden" @click="sidebarOpen = false"></div>

            {{-- Main Content --}}
            <div class="flex-1 flex flex-col min-h-screen">
                {{-- Top Bar --}}
                <header class="sticky top-0 z-30 h-[88px] bg-canvas/80 backdrop-blur-xl border-b border-white/5 flex items-center px-4 sm:px-6 lg:px-8">
                    <button @click="sidebarOpen = true" class="lg:hidden mr-4 text-gray-400 hover:text-white">
                        <x-lucide-menu class="w-5 h-5" />
                    </button>
                    <h1 class="text-lg font-bold text-white">Panel de Administración</h1>
                    <x-theme-toggle class="ml-auto w-10 h-10" />
                </header>

                {{-- Page Content --}}
                <main class="flex-1 px-4 sm:px-6 lg:px-8 py-8">
                    @if (session('success'))
                        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" class="mb-6 p-3.5 rounded-2xl bg-green-500/10 border border-green-500/30 text-green-400 text-xs font-bold flex items-center gap-2">
                            <x-lucide-check-circle-2 class="w-4 h-4 flex-shrink-0" />
                            {{ session('success') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-6 p-3.5 rounded-2xl bg-red-500/10 border border-red-500/30 text-red-400 text-xs font-bold flex items-center gap-2">
                            <x-lucide-alert-circle class="w-4 h-4 flex-shrink-0" />
                            {{ $errors->first() }}
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>

        <x-logout-form />
    </body>
</html>
