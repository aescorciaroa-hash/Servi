<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        {{-- Aplica el tema guardado (claro/oscuro) antes de pintar para evitar parpadeos --}}
        <script>
            if (localStorage.getItem('servigo-auth-theme') === 'light') document.documentElement.classList.add('theme-light');
        </script>
        @include('layouts.partials.head')
    </head>
    <body class="antialiased">
        <div class="auth-page relative min-h-screen bg-[#0a0a0a] light:bg-zinc-100 transition-colors duration-300 flex items-start sm:items-center justify-center px-4 py-6 sm:py-10 overflow-hidden">
            {{-- Fondo: puntos sutiles y brillo naranja --}}
            <div class="pointer-events-none absolute inset-0 opacity-60 light:opacity-40 [background-image:radial-gradient(rgba(255,255,255,0.07)_1px,transparent_1px)] light:[background-image:radial-gradient(rgba(0,0,0,0.08)_1px,transparent_1px)] [background-size:22px_22px]"></div>
            <div class="pointer-events-none absolute -left-40 top-1/3 h-96 w-96 rounded-full bg-[#ff6b00]/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-40 bottom-0 h-96 w-96 rounded-full bg-[#ff6b00]/5 blur-3xl"></div>

            <div
                x-data="{ light: document.documentElement.classList.contains('theme-light'), toggleTheme() { this.light = ! this.light; document.documentElement.classList.toggle('theme-light', this.light); localStorage.setItem('servigo-auth-theme', this.light ? 'light' : 'dark'); } }"
                class="relative w-full max-w-md overflow-hidden rounded-[2.25rem] border border-white/[0.06] light:border-zinc-200 bg-[#161616] light:bg-white shadow-2xl shadow-black/60 light:shadow-zinc-300/60 transition-colors duration-300"
            >
                {{-- Portada con imagen --}}
                <div class="relative {{ $coverHeight ?? 'h-60' }} overflow-hidden">
                    <img src="{{ asset($cover) }}" alt="" class="absolute inset-0 h-full w-full object-cover {{ $coverPosition ?? 'object-center' }}" decoding="async">
                    <div class="absolute inset-0 bg-gradient-to-b from-black/55 via-black/45 to-[#161616] light:to-black/70"></div>

                    <button
                        type="button"
                        @click="toggleTheme()"
                        class="absolute right-4 top-4 z-10 flex h-12 w-12 items-center justify-center rounded-full border border-white/10 bg-black/40 text-[#ff6b00] backdrop-blur-sm transition hover:bg-black/60"
                        x-bind:title="light ? 'Cambiar a modo oscuro' : 'Cambiar a modo claro'"
                        x-bind:aria-label="light ? 'Cambiar a modo oscuro' : 'Cambiar a modo claro'"
                    >
                        <x-lucide-sun class="h-6 w-6" x-show="! light" />
                        <x-lucide-moon class="h-6 w-6" x-show="light" x-cloak />
                    </button>

                    <div class="pointer-events-none relative flex h-full flex-col items-center justify-center px-6 pt-2 text-center">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full border border-[#ff6b00]/60 bg-[#ff6b00]/25 text-[#ff6b00] backdrop-blur-sm">
                            <x-dynamic-component :component="$coverIcon" class="h-7 w-7" />
                        </div>
                        <h1 class="text-3xl sm:text-4xl font-black leading-tight text-white drop-shadow-lg">
                            {!! $coverTitle !!}
                        </h1>
                    </div>
                </div>

                {{-- Contenido del formulario --}}
                <div class="px-6 pb-10 pt-6 sm:px-10">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-sm font-medium text-zinc-400 light:text-zinc-500 transition-colors hover:text-white light:hover:text-zinc-900">
                        <x-lucide-arrow-left class="h-4 w-4" />
                        Volver al inicio
                    </a>

                    @yield('content')
                </div>
            </div>
        </div>
    </body>
</html>
