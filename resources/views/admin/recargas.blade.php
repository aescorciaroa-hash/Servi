@extends('layouts.admin')

@section('title', 'Recargas de saldo · Comercity')

@php($money = fn ($value) => '$'.number_format($value, 0, ',', '.'))

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Recargas de saldo" subtitle="Las recargas con Wompi se abonan solas. Las de Nequi/Daviplata se abonan cuando confirmes que el dinero llegó." glow="bg-emerald-500/10" />

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-6">Por verificar ({{ $pending->count() }})</h2>
        @forelse ($pending as $recharge)
            <div class="rounded-3xl p-5 border border-slate-200 flex flex-col sm:flex-row gap-5 sm:items-center mb-4 last:mb-0">
                @if ($recharge->voucher)
                    <a href="{{ $recharge->voucher }}" target="_blank" rel="noopener" class="shrink-0">
                        <img src="{{ $recharge->voucher }}" alt="Comprobante" class="w-24 h-24 rounded-2xl object-cover border border-slate-200" />
                    </a>
                @endif
                <div class="flex-1 min-w-0">
                    <span class="text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-full bg-yellow-100 text-yellow-700">{{ ucfirst($recharge->payment_method) }}</span>
                    <h3 class="font-extrabold text-slate-900 text-2xl mt-2">{{ $money($recharge->amount) }}</h3>
                    <p class="text-sm text-slate-500">{{ $recharge->user?->name }} · {{ $recharge->user?->email }} · {{ $recharge->created_at->format('d/m/Y h:i a') }}</p>
                </div>
                <div class="flex gap-2 shrink-0">
                    <form method="POST" action="{{ route('admin.recargas.update', $recharge) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="rejected" />
                        <button class="px-4 py-2.5 rounded-xl border border-red-200 text-red-600 font-bold text-sm hover:bg-red-50">Rechazar</button>
                    </form>
                    <form method="POST" action="{{ route('admin.recargas.update', $recharge) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="approved" />
                        <button class="px-4 py-2.5 rounded-xl bg-green-600 text-white font-bold text-sm hover:bg-green-700">Llegó: abonar saldo</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="text-center py-12 bg-slate-50 rounded-3xl border border-slate-100">
                <x-lucide-check-circle-2 class="w-12 h-12 text-green-500 mx-auto mb-3" />
                <p class="text-slate-500 font-bold">No hay recargas por verificar.</p>
            </div>
        @endforelse
    </div>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-4">Historial</h2>
        @forelse ($recent as $recharge)
            <div class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0 text-sm">
                <div class="min-w-0">
                    <p class="font-bold text-slate-900 truncate">{{ $recharge->user?->name }}</p>
                    <p class="text-xs text-slate-400">{{ ucfirst($recharge->payment_method) }} · {{ $recharge->created_at->format('d/m/Y h:i a') }}</p>
                </div>
                <span class="font-black shrink-0 {{ $recharge->status === 'approved' ? 'text-green-600' : 'text-red-500 line-through' }}">{{ $money($recharge->amount) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-400 py-6 text-center">Aún no hay recargas.</p>
        @endforelse
    </div>
</div>
@endsection
