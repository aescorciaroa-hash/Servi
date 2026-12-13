<meta charset="utf-8">
{{-- Tema: claro por defecto; el oscuro se aplica antes de pintar para evitar parpadeos --}}
<script>
    if (localStorage.getItem('servigo-theme') === 'dark') document.documentElement.classList.add('dark');
</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@yield('title', config('app.name', 'Servi-Go'))</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('images/servigo-icon.svg') }}">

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
        ] : null,
        'cart' => \App\Http\Controllers\CartController::items(),
        'location' => session('location', 'Yaguará'),
        'wompiPublicKey' => \App\Services\Wompi::publicKey(),
        'routes' => [
            'home' => route('home'),
            'login' => route('login'),
            'cart' => url('/cart'),
            'orders' => route('orders.store'),
            'promotions' => route('promotions.store'),
            'chat' => route('chat'),
            'logout' => route('logout'),
            'serviceWorker' => asset('sw.js'),
        ],
    ]);
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
