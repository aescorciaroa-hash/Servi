{{-- Fondo oscuro con puntos sutiles y brillo azul difuminado (login, registro e inicio) --}}
@props(['fixed' => false])

<div {{ $attributes->class(['pointer-events-none inset-0 overflow-hidden', 'fixed' => $fixed, 'absolute' => ! $fixed]) }} aria-hidden="true">
    <div class="absolute inset-0 opacity-60 light:opacity-40 [background-image:radial-gradient(rgba(255,255,255,0.07)_1px,transparent_1px)] light:[background-image:radial-gradient(rgba(0,0,0,0.08)_1px,transparent_1px)] [background-size:22px_22px]"></div>
    <div class="absolute -left-40 top-1/3 h-96 w-96 rounded-full bg-gold/5 light:bg-[#3b82f6]/10 blur-3xl"></div>
    <div class="absolute -right-40 bottom-0 h-96 w-96 rounded-full bg-white/[0.03] light:bg-teal-500/10 blur-3xl"></div>
</div>
