@extends('layouts.app')

@section('title', 'Anúnciate en Comercity')

@php
    $money = fn ($value) => '$'.number_format($value, 0, ',', '.');
    $panelUrl = $providerBusiness ? route('provider.show', $providerBusiness) : route('business.register');
    $plans = [
        ['icon' => 'lucide-star', 'tone' => 'tone-amber', 'title' => 'Negocio destacado', 'price' => $money($prices['price_featured_day']).' / día', 'extra' => $money($prices['price_featured_week']).' la semana', 'text' => 'Sales primero en el directorio y en tu categoría con la etiqueta Destacado. Ideal para fines de semana, puentes y fiestas.', 'cta' => 'Destacar mi negocio', 'url' => $panelUrl],
        ['icon' => 'lucide-megaphone', 'tone' => 'tone-coral', 'title' => 'Pauta en la vitrina', 'price' => $money($prices['price_promotion']).' / 24 h', 'extra' => 'Tu promo en la portada', 'text' => 'Publica una oferta con foto en la vitrina principal durante 24 horas. Los clientes te escriben directo por WhatsApp.', 'cta' => 'Pautar una promoción', 'url' => $panelUrl],
        ['icon' => 'lucide-badge-check', 'tone' => 'tone-teal', 'title' => 'Sello verificado', 'price' => $money($prices['price_seal']), 'extra' => 'Pago único', 'text' => 'Revisamos tus documentos y tu perfil muestra el sello Verificado. Genera confianza en clientes y turistas.', 'cta' => 'Solicitar el sello', 'url' => $panelUrl],
        ['icon' => 'lucide-briefcase', 'tone' => 'tone-violet', 'title' => 'Publicar un empleo', 'price' => $money($prices['price_job']), 'extra' => '30 días publicado', 'text' => 'Encuentra personal en el pueblo. Los interesados se postulan por WhatsApp.', 'cta' => 'Publicar vacante', 'url' => route('jobs.index')],
        ['icon' => 'lucide-tag', 'tone' => 'tone-coral', 'title' => 'Clasificados', 'price' => 'Gratis', 'extra' => 'Destacar: '.$money($prices['price_classified_feature']).' / 7 días', 'text' => 'Vende tu moto, arrienda una casa o un lote. Publicar es gratis; si quieres más visitas, lo destacas.', 'cta' => 'Publicar clasificado', 'url' => route('classifieds.index')],
        ['icon' => 'lucide-ticket', 'tone' => 'tone-green', 'title' => 'Reservas turísticas', 'price' => $money($prices['price_referral']), 'extra' => 'Solo por reserva lograda', 'text' => 'Hoteles y restaurantes típicos aparecen en la guía turística. Solo pagas cuando llega una reserva con código Comercity.', 'cta' => 'Ver la guía', 'url' => route('tourism.index')],
    ];
    $services = [
        ['icon' => 'lucide-camera', 'title' => 'Montaje de perfil', 'text' => 'Vamos a tu negocio, tomamos las fotos, armamos el catálogo y dejamos tu perfil listo.', 'message' => 'Hola Comercity, quiero el servicio de montaje de perfil para mi negocio.'],
        ['icon' => 'lucide-qr-code', 'title' => 'Placas y stickers QR', 'text' => 'Imprimimos el QR de tu perfil en placa acrílica o stickers para el mostrador, la vitrina o tus volantes.', 'message' => 'Hola Comercity, quiero placas o stickers con el QR de mi negocio.'],
        ['icon' => 'lucide-handshake', 'title' => 'Patrocinios y convenios', 'text' => 'Empresas e instituciones: banner en la portada, patrocinio de una categoría o de un evento, y convenios de apoyo al comercio local.', 'message' => 'Hola Comercity, quiero información sobre patrocinios o convenios.'],
    ];
@endphp

@section('content')
<div class="space-y-10 pb-12">
    <div class="relative overflow-hidden rounded-[2rem] border border-white/5 bg-surface p-8 sm:p-12 shadow-2xl text-center">
        <div class="absolute -top-28 left-1/2 -translate-x-1/2 w-[32rem] h-72 rounded-full bg-gold/15 blur-3xl"></div>
        <div class="relative max-w-3xl mx-auto">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-black uppercase tracking-[0.2em] tone-coral text-primary"><x-lucide-megaphone class="w-4 h-4" /> Anúnciate</span>
            <h1 class="mt-3 text-3xl sm:text-5xl font-black text-white tracking-tight">Que más gente de Yaguará te encuentre</h1>
            <p class="mt-4 text-sm sm:text-base text-zinc-400">Aparecer en el directorio es gratis. Sin mensualidades ni comisiones por tus ventas: recargas saldo y pagas solo la visibilidad que quieras, cuando la necesites.</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ $panelUrl }}" class="tone-coral px-6 py-3 rounded-full bg-gradient-to-r from-brand to-brand-deep text-white font-extrabold shadow-lg shadow-brand/25">{{ $providerBusiness ? 'Ir a mi panel' : 'Registrar mi negocio gratis' }}</a>
                @auth
                    <a href="{{ route('wallet.index') }}" class="px-6 py-3 rounded-full bg-raised border border-white/10 text-white font-bold">Recargar saldo</a>
                @endauth
            </div>
            @if ($contactsLastMonth > 0)
                <p class="mt-6 text-sm font-bold text-zinc-300">En los últimos 30 días Comercity generó <span class="text-primary">{{ number_format($contactsLastMonth, 0, ',', '.') }} contactos</span> para los negocios del pueblo.</p>
            @endif
        </div>
    </div>

    <section class="space-y-4">
        <h2 class="text-2xl font-black text-white tracking-tight">Planes de visibilidad</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($plans as $plan)
                <div class="{{ $plan['tone'] }} flex flex-col rounded-[1.75rem] border border-white/5 bg-surface p-6">
                    <span class="w-11 h-11 rounded-2xl bg-brand/10 text-primary flex items-center justify-center"><x-dynamic-component :component="$plan['icon']" class="w-5 h-5" /></span>
                    <h3 class="mt-4 text-lg font-extrabold text-white">{{ $plan['title'] }}</h3>
                    <p class="mt-1 text-2xl font-black text-primary">{{ $plan['price'] }}</p>
                    <p class="text-xs font-bold text-zinc-500">{{ $plan['extra'] }}</p>
                    <p class="mt-3 text-sm text-zinc-400 flex-1">{{ $plan['text'] }}</p>
                    <a href="{{ $plan['url'] }}" class="mt-5 py-2.5 rounded-xl bg-raised border border-white/10 text-center text-sm font-bold text-white hover:border-primary/40">{{ $plan['cta'] }}</a>
                </div>
            @endforeach
        </div>
    </section>

    <section id="servicios" class="space-y-4 scroll-mt-28">
        <h2 class="text-2xl font-black text-white tracking-tight">Servicios de Comercity</h2>
        <div class="grid md:grid-cols-3 gap-4">
            @foreach ($services as $service)
                @php($link = $whatsapp($service['message']))
                <div class="flex flex-col rounded-[1.75rem] border border-white/5 bg-surface p-6">
                    <span class="w-11 h-11 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center"><x-dynamic-component :component="$service['icon']" class="w-5 h-5" /></span>
                    <h3 class="mt-4 text-lg font-extrabold text-white">{{ $service['title'] }}</h3>
                    <p class="mt-2 text-sm text-zinc-400 flex-1">{{ $service['text'] }}</p>
                    @if ($link)
                        <a href="{{ $link }}" target="_blank" rel="noopener" class="mt-5 py-2.5 rounded-xl bg-[#25D366] text-center text-sm font-extrabold text-white flex items-center justify-center gap-1.5"><x-lucide-message-circle class="w-4 h-4" /> Cotizar por WhatsApp</a>
                    @else
                        <p class="mt-5 text-xs text-zinc-500">Escríbenos desde el chat del asistente para cotizar.</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
