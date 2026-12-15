<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="antialiased">
        @php($role = auth()->user()?->roleName())

        <div class="relative min-h-screen bg-canvas">
            {{-- Fondo con puntos y brillo azul (solo en las páginas que lo piden, p. ej. el inicio) --}}
            @hasSection('glow-background')
                <x-glow-background fixed class="z-0" />
            @endif

            <x-header />

            @unless ($role === 'admin')
                <x-chat-bubble />
            @endunless

            <main class="relative max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                @yield('content')
            </main>
        </div>

        @if ($role === 'provider')
            <x-promotion-checkout-modal />
        @endif

        @if (in_array($role, ['client', 'provider'], true))
            <x-payment-gateway />
        @endif

        <x-logout-form />
    </body>
</html>
