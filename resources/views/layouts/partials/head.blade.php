<meta charset="utf-8">
{{-- Tema: claro por defecto; el oscuro se aplica antes de pintar para evitar parpadeos --}}
<script>
    if (localStorage.getItem('servigo-theme') === 'dark') document.documentElement.classList.add('dark');
</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@yield('title', config('app.name', 'Servi-Go'))</title>
<link rel="icon" href="{{ asset('favicon.ico') }}?v=2026" sizes="any">
<link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-64.png') }}?v=2026">
<link rel="icon" type="image/svg+xml" sizes="any" href="{{ asset('images/servigo-favicon.svg') }}?v=vector1">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}?v=2026b">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=vector1">
<meta name="theme-color" content="#092447">

<!-- Wompi Checkout Script -->
<script src="https://checkout.wompi.co/widget.js" defer></script>

@php
    $authUser = auth()->user();
@endphp

<script>
    window.ServiGo = @js([
        'user' => $authUser ? [
            'id' => (string) $authUser->id,
            'name' => $authUser->name,
            'email' => $authUser->email,
            'phone' => $authUser->phone,
            'address' => $authUser->address,
            'role' => $authUser->roleName(),
            'businessId' => optional($authUser->businesses()->orderBy('id')->first())->id,
            'balance' => $authUser->balance,
        ] : null,
        'location' => session('location', 'Yaguará'),
        'wompiPublicKey' => \App\Services\Wompi::publicKey(),
        'routes' => [
            'home' => route('home'),
            'login' => route('login'),
            'promotions' => route('promotions.store'),
            'wallet' => route('wallet.index'),
            'contact' => url('/contact'),
            'chat' => route('chat'),
            'logout' => route('logout'),
            'serviceWorker' => asset('sw.js'),
        ],
    ]);
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
