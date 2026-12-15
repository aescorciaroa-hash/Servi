{{-- Distintivo de un medio de pago (texto con los colores de la marca, sin imágenes externas). --}}
@props(['name', 'size' => 'md'])
@php
    $h = $size === 'sm' ? 'h-6 min-w-[38px] text-[9px]' : 'h-9 min-w-[54px] text-[11px]';
@endphp
<span {{ $attributes->merge(['class' => "keep-colors inline-flex shrink-0 items-center justify-center rounded-md px-1.5 font-black leading-none select-none $h"]) }}
    @switch($name)
        @case('visa') style="background:#ffffff;color:#1a1f71;box-shadow:inset 0 0 0 1px #e2e8f0" @break
        @case('mastercard') style="background:#ffffff;box-shadow:inset 0 0 0 1px #e2e8f0" @break
        @case('amex') style="background:#2e77bc;color:#ffffff" @break
        @case('diners') style="background:#ffffff;color:#0a4a8f;box-shadow:inset 0 0 0 1px #e2e8f0" @break
        @case('pse') style="background:#ffffff;box-shadow:inset 0 0 0 1px #e2e8f0" @break
        @case('nequi') style="background:#200a4f;color:#ffffff" @break
        @case('bancolombia') style="background:#fdda24;color:#111111" @break
        @case('daviplata') style="background:#ed1c24;color:#ffffff" @break
        @case('efecty') style="background:#ffd200;color:#0d2a6b" @break
        @case('card') style="background:#0f172a;color:#ffffff" @break
    @endswitch
>
    @switch($name)
        @case('visa')<span class="italic tracking-tight" style="font-size:1.35em">VISA</span>@break
        @case('mastercard')
            <span class="relative flex items-center"><span class="block rounded-full" style="width:1.5em;height:1.5em;background:#eb001b"></span><span class="block rounded-full -ml-[0.6em] mix-blend-multiply" style="width:1.5em;height:1.5em;background:#f79e1b"></span></span>
            @break
        @case('amex')<span class="tracking-tight">AMEX</span>@break
        @case('diners')<span class="tracking-tight">Diners</span>@break
        @case('pse')<span class="flex items-center justify-center rounded-full text-[#ffffff] lowercase" style="width:2.1em;height:2.1em;background:#0b4f9c;font-size:1em">pse</span>@break
        @case('nequi')<span class="relative lowercase tracking-tight" style="font-size:1.15em">nequi<span class="absolute -top-0.5 -right-1.5 h-1.5 w-1.5 rounded-full" style="background:#da0081"></span></span>@break
        @case('bancolombia')<span class="tracking-tight">Bancolombia</span>@break
        @case('daviplata')<span class="tracking-tight">DaviPlata</span>@break
        @case('efecty')<span class="lowercase tracking-tight" style="font-size:1.15em">efecty</span>@break
        @case('card')<x-lucide-credit-card class="h-[1.6em] w-[1.6em]" />@break
    @endswitch
</span>
