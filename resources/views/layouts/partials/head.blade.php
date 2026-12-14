<meta charset="utf-8">
{{-- Tema: claro por defecto; el oscuro se aplica antes de pintar para evitar parpadeos --}}
<script>
    if (localStorage.getItem('servigo-theme') === 'dark') document.documentElement.classList.add('dark');
</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@yield('title', 'Comercity')</title>
<link rel="icon" href="{{ asset('favicon.ico') }}?v=2026d" sizes="any">
<link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-64.png') }}?v=2026d">
<link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/servigo-icon.png') }}?v=2026d">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}?v=2026d">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2026e">
<meta name="theme-color" content="#092447">

{{-- El script de Wompi se carga solo en la página de recargas (resources/js/servigo/wallet.js) --}}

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

{{-- Si una foto reducida (/thumbs/...) no carga, se muestra la original en vez del reemplazo --}}
<script>
document.addEventListener('error', function (e) {
    var img = e.target;
    if (img.tagName !== 'IMG' || img.dataset.thumbFallback || !/\/thumbs\/\d+\//.test(img.currentSrc || img.src)) return;
    img.dataset.thumbFallback = '1';
    e.stopPropagation();
    img.removeAttribute('srcset');
    img.src = (img.currentSrc || img.src).replace(/\/thumbs\/\d+(\/.*)\.webp(\?.*)?$/, '$1');
}, true);
</script>
