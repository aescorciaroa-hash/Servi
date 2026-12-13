<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="antialiased">
        @php($role = auth()->user()?->roleName())

        <div class="sg-app relative min-h-screen bg-canvas">
            <x-header />

            @unless ($role === 'admin')
                <x-chat-bubble />
            @endunless

            <main class="sg-main relative max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                @yield('content')
            </main>
        </div>

        @if ($role === 'provider')
            <x-promotion-checkout-modal />
        @endif

        <x-logout-form />
    </body>
</html>
