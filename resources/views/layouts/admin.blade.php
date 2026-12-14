<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="antialiased">

        @php
            // Pendientes que se muestran como contador en el menú
            $pendingRecharges = \App\Models\WalletTransaction::pendingRecharges()->count();
            $pendingSeals = \App\Models\Business::where('seal_status', 'requested')->count();
            $navItems = [
                ['label' => 'Dashboard', 'icon' => 'lucide-layout-dashboard', 'tone' => 'tone-teal', 'route' => 'admin.dashboard'],
                ['label' => 'Negocios y sellos', 'icon' => 'lucide-store', 'tone' => 'tone-amber', 'route' => 'admin.negocios', 'badge' => $pendingSeals],
                ['label' => 'Recargas', 'icon' => 'lucide-wallet', 'tone' => 'tone-green', 'route' => 'admin.recargas', 'badge' => $pendingRecharges],
                ['label' => 'Patrocinios', 'icon' => 'lucide-handshake', 'tone' => 'tone-coral', 'route' => 'admin.patrocinios'],
                ['label' => 'Eventos', 'icon' => 'lucide-calendar', 'tone' => 'tone-violet', 'route' => 'admin.eventos'],
                ['label' => 'Usuarios', 'icon' => 'lucide-users', 'tone' => 'tone-teal', 'route' => 'admin.usuarios'],
                ['label' => 'Ingresos', 'icon' => 'lucide-bar-chart-3', 'tone' => 'tone-green', 'route' => 'admin.reportes'],
                ['label' => 'Ajustes', 'icon' => 'lucide-settings', 'tone' => 'tone-violet', 'route' => 'admin.ajustes'],
            ];
            $current = collect($navItems)->first(fn ($item) => request()->routeIs($item['route']));
        @endphp

        <div class="min-h-screen bg-canvas flex" x-data="{ sidebarOpen: false }">

            {{-- Sidebar - Desktop --}}
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 flex flex-col h-dvh bg-surface border-r border-white/5 transform transition-transform duration-300 lg:translate-x-0 lg:sticky lg:top-0 lg:h-dvh">

                {{-- Sidebar Header --}}
                <div class="flex shrink-0 items-center justify-between px-6 h-[76px] border-b border-white/5">
                    <a href="{{ route('home') }}" class="flex items-center space-x-3 group">
                        <x-servigo-icon width="256" height="256" aria-hidden="true"
                            class="h-[50px] w-auto object-contain drop-shadow-md group-hover:scale-105 transition-all duration-300"
                        />
                        <div class="flex flex-col justify-center">
                            <span class="text-2xl font-black tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-primary to-highlight drop-shadow-md leading-none mb-1">
                                Comercity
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
                <div class="shrink-0 px-4 py-3">
                    <div class="flex items-center gap-3 rounded-2xl border border-white/5 bg-raised px-3 py-2.5">
                        <x-admin.avatar :name="auth()->user()->name" size="h-9 w-9 text-xs" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-white">{{ auth()->user()->name }}</p>
                            <p class="flex items-center gap-1 text-[11px] font-bold text-money"><x-lucide-shield-check class="h-3 w-3" /> Super admin</p>
                        </div>
                    </div>
                </div>
                <p class="shrink-0 px-7 pb-1 text-[10px] font-black uppercase tracking-[0.18em] text-gray-600">Menú</p>

                {{-- Navigation --}}
                <nav class="flex-1 min-h-0 overflow-y-auto px-4 space-y-1">
                    @foreach ($navItems as $item)
                        @php($isActive = request()->routeIs($item['route']))
                        <a
                            href="{{ route($item['route']) }}"
                            class="{{ $item['tone'] }} relative flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold transition-all group {{ $isActive ? 'bg-brand/12 text-white' : 'text-gray-500 hover:text-white hover:bg-white/5' }}"
                        >
                            @if ($isActive)<span class="absolute -left-4 top-2 bottom-2 w-1 rounded-r-full bg-primary"></span>@endif
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $isActive ? 'bg-brand text-[#ffffff] shadow-md shadow-brand/30' : 'bg-brand/10 text-primary' }}">
                                <x-dynamic-component :component="$item['icon']" class="w-4 h-4" />
                            </span>
                            <span>{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="ml-auto min-w-5 rounded-full bg-primary px-1.5 py-0.5 text-center text-[10px] font-black text-canvas">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                {{-- Sidebar Footer --}}
                <div class="shrink-0 p-4 border-t border-white/5">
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
            <div class="flex-1 min-w-0 flex flex-col min-h-screen">
                {{-- Top Bar --}}
                <header class="sticky top-0 z-30 h-[76px] bg-canvas/80 backdrop-blur-xl border-b border-white/5 flex items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button @click="sidebarOpen = true" class="lg:hidden flex h-10 w-10 items-center justify-center rounded-xl bg-surface border border-white/5 text-gray-400 hover:text-white">
                        <x-lucide-menu class="w-5 h-5" />
                    </button>
                    <div class="min-w-0">
                        <p class="flex items-center gap-1.5 text-[11px] font-bold text-gray-500">
                            <span>Administración</span><x-lucide-chevron-right class="h-3 w-3" /><span class="text-primary {{ $current['tone'] ?? '' }}">{{ $current['label'] ?? 'Panel' }}</span>
                        </p>
                        <p class="truncate text-base font-extrabold text-white first-letter:uppercase">{{ now()->translatedFormat('l j \\d\\e F, Y') }}</p>
                    </div>
                    <a href="{{ route('home') }}" target="_blank" class="ml-auto hidden sm:flex items-center gap-2 rounded-xl border border-white/5 bg-surface px-3.5 py-2 text-xs font-bold text-gray-300 hover:text-white">
                        <x-lucide-external-link class="h-3.5 w-3.5" /> Ver el sitio
                    </a>
                    <x-theme-toggle class="ml-auto sm:ml-0 w-10 h-10" />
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
