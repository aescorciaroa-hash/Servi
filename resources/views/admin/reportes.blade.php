@extends('layouts.admin')

@section('title', 'Ingresos · Servi-Go')

@php($money = fn ($value) => '$'.number_format($value, 0, ',', '.'))

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Ingresos" subtitle="Lo que gana Servi-Go sin cobrar comisiones por las ventas de los negocios." glow="bg-green-500/10">
        <form method="GET" class="flex gap-2">
            @foreach ([1 => 'Último mes', 3 => '3 meses', 6 => '6 meses', 12 => '12 meses'] as $value => $label)
                <button name="meses" value="{{ $value }}" class="px-4 py-2 rounded-full text-xs font-bold {{ $months === $value ? 'bg-[#ff6b00] text-white' : 'bg-white/10 text-gray-300' }}">{{ $label }}</button>
            @endforeach
        </form>
    </x-admin.page-header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Visibilidad (saldo)</h3>
            <p class="text-3xl font-black text-[#00a859]">{{ $money($walletRevenue) }}</p>
        </div>
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Patrocinios (estimado)</h3>
            <p class="text-3xl font-black text-black">{{ $money($sponsorRevenue) }}</p>
        </div>
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Reservas referidas</h3>
            <p class="text-3xl font-black text-purple-600">{{ $money($referralRevenue) }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ $referrals->count() }} × {{ $money($referralPrice) }} (por cobrar)</p>
        </div>
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Recargas recibidas</h3>
            <p class="text-3xl font-black text-emerald-600">{{ $money($recharges) }}</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
            <h2 class="text-xl font-extrabold text-slate-900 mb-4">Ingresos por fuente</h2>
            @foreach (\App\Models\WalletTransaction::CONCEPTS as $concept => $label)
                @continue($concept === 'recarga')
                @php($row = $byConcept[$concept] ?? null)
                <div class="flex items-center justify-between py-3 border-b border-slate-100 last:border-0">
                    <div>
                        <p class="font-bold text-slate-800">{{ $label }}</p>
                        <p class="text-xs text-slate-400">{{ $row->quantity ?? 0 }} ventas</p>
                    </div>
                    <span class="font-black text-slate-900">{{ $money($row->total ?? 0) }}</span>
                </div>
            @endforeach
        </div>

        <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
            <h2 class="text-xl font-extrabold text-slate-900 mb-4">Negocios con más contactos</h2>
            @forelse ($topBusinesses as $business)
                <div class="flex items-center justify-between py-2.5 border-b border-slate-100 last:border-0 text-sm">
                    <span class="font-bold text-slate-800 truncate">{{ $business->name }}</span>
                    <span class="text-slate-500 shrink-0"><b class="text-[#ff6b00]">{{ $business->contacts_count }}</b> contactos · {{ $business->views_count }} visitas</span>
                </div>
            @empty
                <p class="text-sm text-slate-400">Sin datos todavía.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl overflow-x-auto">
        <h2 class="text-xl font-extrabold text-slate-900 mb-1">Reservas referidas desde la guía turística</h2>
        <p class="text-sm text-slate-500 mb-4">Confirma con el negocio cuáles se concretaron (el cliente da el código) y cobra la comisión acordada.</p>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400 border-b border-slate-100"><th class="py-2 pr-4">Código</th><th class="py-2 pr-4">Negocio</th><th class="py-2">Fecha</th></tr></thead>
            <tbody>
                @forelse ($referrals as $referral)
                    <tr class="border-b border-slate-50">
                        <td class="py-2.5 pr-4 font-mono font-bold text-purple-600">{{ $referral->referral_code }}</td>
                        <td class="py-2.5 pr-4 text-slate-700">{{ $referral->business?->name }}</td>
                        <td class="py-2.5 text-slate-400">{{ $referral->created_at->format('d/m/Y h:i a') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-6 text-center text-slate-400">Aún no hay reservas referidas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($sponsors->isNotEmpty())
        <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
            <h2 class="text-xl font-extrabold text-slate-900 mb-4">Patrocinios vigentes</h2>
            @foreach ($sponsors as $sponsor)
                <div class="flex items-center justify-between py-2.5 border-b border-slate-100 last:border-0 text-sm">
                    <span class="font-bold text-slate-800">{{ $sponsor->name }} <span class="font-normal text-slate-400">· {{ $sponsor->placementLabel() }}</span></span>
                    <span class="font-black text-slate-900">{{ $money($sponsor->monthly_amount) }}/mes</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
