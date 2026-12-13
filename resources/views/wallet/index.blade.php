@extends('layouts.app')

@section('title', 'Mi saldo · Servi-Go')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-12">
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
            x-data="walletRecharge({ prefix: @js($referencePrefix), min: {{ $minRecharge }} })"
            x-ref="form"
            @submit="submit($event)"
            class="lg:col-span-3 rounded-[2rem] border border-white/5 bg-surface p-6 sm:p-7 space-y-5"
        >
            @csrf
            <input type="hidden" name="payment_method" :value="method" />
            <input type="hidden" name="transaction_id" x-ref="transaction" />

            <h2 class="text-xl font-black text-white flex items-center gap-2"><x-lucide-plus-circle class="w-5 h-5 text-[#ff6b00]" /> Recargar saldo</h2>

            <div>
                <label class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-2">¿Cuánto quieres recargar?</label>
                <div class="grid grid-cols-4 gap-2 mb-3">
                    @foreach ($suggested as $value)
                        <button type="button" @click="amount = {{ $value }}"
                            :class="amount == {{ $value }} ? 'bg-[#ff6b00] text-white border-transparent' : 'bg-raised text-zinc-300 border-white/10 hover:text-white'"
                            class="py-2.5 rounded-xl border text-sm font-bold transition-colors">${{ number_format($value / 1000, 0) }} mil</button>
                    @endforeach
                </div>
                <input type="number" name="amount" x-model.number="amount" min="{{ $minRecharge }}" step="1000" required
                    class="w-full bg-raised border border-white/10 rounded-xl px-4 py-3 text-lg font-bold text-white focus:outline-none focus:border-[#ff6b00]" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="method = 'wompi'"
                    :class="method === 'wompi' ? 'border-[#ff6b00] bg-field text-white' : 'border-white/10 bg-raised text-zinc-400'"
                    class="p-4 rounded-2xl border flex flex-col items-center gap-1.5 transition-colors">
                    <x-lucide-credit-card class="w-6 h-6 text-[#ff6b00]" />
                    <span class="text-sm font-extrabold">Wompi</span>
                    <span class="text-[10px] text-zinc-500">PSE, tarjetas, Bancolombia</span>
                </button>
                <button type="button" @click="method = 'nequi'"
                    :class="method !== 'wompi' ? 'border-[#ff6b00] bg-field text-white' : 'border-white/10 bg-raised text-zinc-400'"
                    class="p-4 rounded-2xl border flex flex-col items-center gap-1.5 transition-colors">
                    <span class="w-6 h-6 rounded-lg bg-pink-600 text-white text-xs font-black flex items-center justify-center">N</span>
                    <span class="text-sm font-extrabold">Nequi / Daviplata</span>
                    <span class="text-[10px] text-zinc-500">Transferencia + comprobante</span>
                </button>
            </div>

            <div x-show="method !== 'wompi'" x-cloak class="space-y-3">
                <div class="rounded-2xl bg-raised border border-white/5 p-4 text-sm space-y-1.5">
                    <div class="flex justify-between"><span class="text-zinc-500">Número Nequi / Daviplata</span><span class="font-mono font-bold text-white">{{ $account['number'] }}</span></div>
                    <div class="flex justify-between"><span class="text-zinc-500">Titular</span><span class="text-zinc-300">{{ $account['holder'] }}</span></div>
                </div>
                <select x-model="method" class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white">
                    <option value="nequi">Transferí por Nequi</option>
                    <option value="daviplata">Transferí por Daviplata</option>
                </select>
                <input type="file" name="voucher" accept="image/*"
                    class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-xs text-zinc-300 file:mr-3 file:py-1 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#ff6b00]/20 file:text-[#ff6b00]" />
                <p class="text-xs text-zinc-500">El saldo se abona cuando verifiquemos la transferencia (normalmente el mismo día).</p>
            </div>

            <p x-show="error" x-text="error" class="text-sm font-semibold text-red-400"></p>

            <button type="submit" class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-[#ff6b00] to-[#ff4500] text-white font-extrabold py-3.5 rounded-xl shadow-lg shadow-[#ff6b00]/25">
                <x-lucide-wallet class="w-5 h-5" />
                <span x-text="method === 'wompi' ? 'Pagar con Wompi' : 'Enviar comprobante'"></span>
            </button>
        </form>

        {{-- Movimientos --}}
        <div class="lg:col-span-2 rounded-[2rem] border border-white/5 bg-surface p-6 sm:p-7">
            <h2 class="text-xl font-black text-white mb-4 flex items-center gap-2"><x-lucide-receipt class="w-5 h-5 text-[#ff6b00]" /> Movimientos</h2>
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
