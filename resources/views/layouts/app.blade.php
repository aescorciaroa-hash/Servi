<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="antialiased">
        @php($role = auth()->user()?->roleName())

        <div class="relative min-h-screen bg-[#0a0a0a]">
            {{-- Fondo con puntos y brillo naranja (solo en las páginas que lo piden, p. ej. el inicio) --}}
            @hasSection('glow-background')
                <x-glow-background fixed class="z-0" />
            @endif

            <x-header />

            @unless (in_array($role, ['delivery', 'admin'], true))
                <x-cart-drawer />
                <x-chat-bubble />
            @endunless

            <main class="relative max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                @yield('content')
            </main>
        </div>

        @unless (in_array($role, ['delivery', 'admin'], true))
            <x-promotion-checkout-modal />
        @endunless

        <x-logout-form />
    </body>
</html>
