@extends('layouts.app')

@section('title', 'Mi saldo · Comercity')

@section('content')
<div class="tone-green max-w-5xl mx-auto space-y-6 pb-12">
    {{-- Saldo --}}
    <div class="relative overflow-hidden rounded-[2rem] border border-white/5 bg-surface p-7 sm:p-9 shadow-2xl">
        <div class="absolute -top-24 -right-20 w-72 h-72 rounded-full bg-emerald-500/10 blur-3xl"></div>
        <div class="relative flex flex-col md:flex-row md:items-end md:justify-between gap-6">
            <div>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-black uppercase tracking-[0.18em] text-emerald-400">
                    <x-lucide-wallet class="w-4 h-4" /> Saldo prepago
                </span>
                <p class="mt-2 text-5xl sm:text-6xl font-black text-white tracking-tight">${{ number_format($balance, 0, ',', '.') }}</p>
                <p class="mt-2 text-sm text-zinc-400 max-w-xl">Recarga cuando quieras y úsalo solo cuando lo necesites: sin mensualidades ni cobros automáticos.</p>
            </div>
            <ul class="grid grid-cols-2 gap-2 text-xs text-zinc-300">
                <li class="rounded-2xl bg-white/[0.04] border border-white/[0.06] px-3 py-2"><span class="block text-zinc-500">Destacado 1 día</span><b class="text-white">${{ number_format($prices['price_featured_day'], 0, ',', '.') }}</b></li>
                <li class="rounded-2xl bg-white/[0.04] border border-white/[0.06] px-3 py-2"><span class="block text-zinc-500">Destacado 7 días</span><b class="text-white">${{ number_format($prices['price_featured_week'], 0, ',', '.') }}</b></li>
                <li class="rounded-2xl bg-white/[0.04] border border-white/[0.06] px-3 py-2"><span class="block text-zinc-500">Pauta 24 horas</span><b class="text-white">${{ number_format($prices['price_promotion'], 0, ',', '.') }}</b></li>
                <li class="rounded-2xl bg-white/[0.04] border border-white/[0.06] px-3 py-2"><span class="block text-zinc-500">Publicar empleo</span><b class="text-white">${{ number_format($prices['price_job'], 0, ',', '.') }}</b></li>
            </ul>
        </div>
    </div>

    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm font-bold flex items-center gap-2">
            <x-lucide-check-circle-2 class="w-4 h-4 shrink-0" /> {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-red-500/10 border border-red-500/30 text-red-400 text-sm font-bold flex items-center gap-2">
            <x-lucide-alert-circle class="w-4 h-4 shrink-0" /> {{ $errors->first() }}
        </div>
    @endif

    <div class="grid lg:grid-cols-5 gap-6">
        {{-- Recargar --}}
        <form
            method="POST"
            action="{{ route('wallet.recharge') }}"
            enctype="multipart/form-data"
            x-data="walletRecharge({ prefix: @js($referencePrefix), min: {{ $minRecharge }}, sandbox: @js($sandbox), simulateUrl: @js(route('wallet.simulate')) })"
            x-ref="form"
            @submit="submit($event)"
            class="min-w-0 lg:col-span-3 rounded-[2rem] border border-white/5 bg-surface p-6 sm:p-7 space-y-5"
        >
            @csrf
            <input type="hidden" name="payment_method" :value="isTransfer ? transferWith : 'wompi'" />
            <input type="hidden" name="transaction_id" x-ref="transaction" />

            <h2 class="text-xl font-black text-white flex items-center gap-2"><x-lucide-plus-circle class="w-5 h-5 text-primary" /> Recargar saldo</h2>

            <div>
                <label class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-2">¿Cuánto quieres recargar?</label>
                <div class="grid grid-cols-4 gap-2 mb-3">
                    @foreach ($suggested as $value)
                        <button type="button" @click="amount = {{ $value }}"
                            :class="amount == {{ $value }} ? 'bg-brand text-white border-transparent' : 'bg-raised text-zinc-300 border-white/10 hover:text-white'"
                            class="py-2.5 rounded-xl border text-sm font-bold transition-colors">${{ number_format($value / 1000, 0) }} mil</button>
                    @endforeach
                </div>
                <input type="number" name="amount" x-model.number="amount" min="{{ $minRecharge }}" step="1000" required
                    class="w-full bg-raised border border-white/10 rounded-xl px-4 py-3 text-lg font-bold text-white focus:outline-none focus:border-primary" />
            </div>

            <div>
                <label class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-2">¿Cómo quieres pagar?</label>
                @php
                    $methods = [
                        ['id' => 'card', 'name' => 'Tarjeta', 'hint' => 'Crédito o débito', 'bg' => '#1f2a44', 'fg' => '#ffffff', 'icon' => 'credit-card'],
                        ['id' => 'pse', 'name' => 'PSE', 'hint' => 'Débito bancario', 'bg' => '#0b4f9c', 'fg' => '#ffffff', 'text' => 'PSE'],
                        ['id' => 'nequi_push', 'name' => 'Nequi', 'hint' => 'Notificación en la app', 'bg' => '#200a4f', 'fg' => '#ffffff', 'text' => 'N', 'dot' => '#da0081'],
                        ['id' => 'bancolombia', 'name' => 'Bancolombia', 'hint' => 'Botón de pago', 'bg' => '#fdda24', 'fg' => '#111111', 'text' => 'B'],
                        ['id' => 'daviplata_otp', 'name' => 'Daviplata', 'hint' => 'Código por SMS', 'bg' => '#ed1c24', 'fg' => '#ffffff', 'text' => 'D'],
                        ['id' => 'efecty', 'name' => 'Efecty', 'hint' => 'Efectivo en puntos', 'bg' => '#ffd200', 'fg' => '#111111', 'icon' => 'store'],
                    ];
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    @foreach ($methods as $item)
                        <button type="button" @click="method = '{{ $item['id'] }}'"
                            :class="method === '{{ $item['id'] }}' ? 'border-primary bg-field ring-2 ring-primary/30' : 'border-white/10 bg-raised hover:border-white/20'"
                            class="relative min-w-0 p-3 rounded-2xl border flex items-center gap-2.5 text-left transition-all">
                            <span class="keep-colors relative w-9 h-9 shrink-0 rounded-xl flex items-center justify-center text-[11px] font-black" style="background: {{ $item['bg'] }}; color: {{ $item['fg'] }}">
                                @isset($item['icon'])
                                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="w-4.5 h-4.5" />
                                @else
                                    {{ $item['text'] }}
                                @endisset
                                @isset($item['dot'])<span class="absolute top-1 right-1 w-1.5 h-1.5 rounded-full" style="background: {{ $item['dot'] }}"></span>@endisset
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-extrabold text-white leading-tight">{{ $item['name'] }}</span>
                                <span class="block text-[10px] text-zinc-500 leading-tight truncate">{{ $item['hint'] }}</span>
                            </span>
                        </button>
                    @endforeach
                    <button type="button" @click="method = 'transfer'"
                        :class="method === 'transfer' ? 'border-primary bg-field ring-2 ring-primary/30' : 'border-white/10 bg-raised hover:border-white/20'"
                        class="col-span-full min-w-0 p-3 rounded-2xl border flex items-center gap-2.5 text-left transition-all">
                        <span class="w-9 h-9 shrink-0 rounded-xl flex items-center justify-center bg-emerald-500/15 text-emerald-400">
                            <x-lucide-receipt-text class="w-4.5 h-4.5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-extrabold text-white leading-tight">Transferencia</span>
                            <span class="block text-[10px] text-zinc-500 leading-tight truncate">Nequi o Daviplata + comprobante</span>
                        </span>
                    </button>
                </div>
                <p class="mt-3 flex items-start gap-1.5 text-[11px] text-zinc-500">
                    <x-lucide-shield-check class="w-3.5 h-3.5 shrink-0 mt-px text-emerald-400" /><span>
                    @if ($sandbox)
                        Pasarela en <b class="text-amber-400">modo de prueba</b>: los pagos son simulados y no se cobra dinero real.
                    @else
                        Pago seguro procesado por Wompi (Bancolombia). Comercity nunca ve los datos de tu tarjeta.
                    @endif
                </span></p>
            </div>

            <div x-show="isTransfer" x-cloak class="space-y-3">
                <div class="rounded-2xl bg-raised border border-white/5 p-4 text-sm space-y-1.5">
                    <div class="flex justify-between"><span class="text-zinc-500">Número Nequi / Daviplata</span><span class="font-mono font-bold text-white">{{ $account['number'] }}</span></div>
                    <div class="flex justify-between"><span class="text-zinc-500">Titular</span><span class="text-zinc-300">{{ $account['holder'] }}</span></div>
                </div>
                <select x-model="transferWith" class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white">
                    <option value="nequi">Transferí por Nequi</option>
                    <option value="daviplata">Transferí por Daviplata</option>
                </select>
                <input type="file" name="voucher" accept="image/*"
                    class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-xs text-zinc-300 file:mr-3 file:py-1 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-brand/20 file:text-primary" />
                <p class="text-xs text-zinc-500">El saldo se abona cuando verifiquemos la transferencia (normalmente el mismo día).</p>
            </div>

            <p x-show="error" x-text="error" class="text-sm font-semibold text-red-400"></p>

            <button type="submit" class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-brand to-brand-deep text-white font-extrabold py-3.5 rounded-xl shadow-lg shadow-brand/25">
                <x-lucide-lock class="w-5 h-5" />
                <span x-text="buttonLabel"></span>
            </button>

            @if ($sandbox)
                @include('wallet.partials.checkout')
            @endif
        </form>

        {{-- Movimientos --}}
        <div class="min-w-0 lg:col-span-2 rounded-[2rem] border border-white/5 bg-surface p-6 sm:p-7">
            <h2 class="text-xl font-black text-white mb-4 flex items-center gap-2"><x-lucide-receipt class="w-5 h-5 text-primary" /> Movimientos</h2>
            @forelse ($transactions as $movement)
                <div class="flex items-center justify-between gap-3 py-3 border-b border-white/5 last:border-0">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-white truncate">{{ $movement->description ?: $movement->conceptLabel() }}</p>
                        <p class="text-xs text-zinc-500">{{ $movement->created_at->format('d/m/Y h:i a') }}
                            @if ($movement->status === 'pending') · <span class="text-amber-400 font-semibold">En verificación</span>@endif
                            @if ($movement->status === 'rejected') · <span class="text-red-400 font-semibold">Rechazada</span>@endif
                        </p>
                    </div>
                    <span class="text-sm font-black shrink-0 {{ $movement->type === 'recharge' ? 'text-emerald-400' : 'text-zinc-300' }}">
                        {{ $movement->type === 'recharge' ? '+' : '−' }}${{ number_format($movement->amount, 0, ',', '.') }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-zinc-500 py-8 text-center">Aún no tienes movimientos.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
