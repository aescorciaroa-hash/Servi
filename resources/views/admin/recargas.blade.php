@extends('layouts.admin')

@section('title', 'Recargas de saldo · Comercity')

@php($money = fn ($value) => '$'.number_format($value, 0, ',', '.'))
@php($approved = $recent->where('status', 'approved'))

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Recargas de saldo" subtitle="Las recargas con Wompi se abonan solas. Las de Nequi o Daviplata se abonan cuando confirmes que el dinero llegó a la cuenta." icon="lucide-wallet" tone="tone-teal" eyebrow="Dinero de los negocios" />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat label="Por verificar" :value="$pending->count()" :hint="$money($pending->sum('amount')).' en espera'" icon="lucide-hourglass" tone="tone-amber" :alert="$pending->isNotEmpty()" />
        <x-admin.stat label="Abonadas" :value="$approved->count()" hint="En el historial reciente" icon="lucide-check-circle-2" tone="tone-teal" />
        <x-admin.stat label="Dinero recibido" :value="$money($approved->sum('amount'))" hint="Recargas aprobadas" icon="lucide-banknote" tone="tone-green" value-class="text-money" />
        <x-admin.stat label="Rechazadas" :value="$recent->where('status', 'rejected')->count()" hint="No llegó el dinero" icon="lucide-x-circle" tone="tone-coral" />
    </div>

    <x-admin.panel title="Por verificar" :count="$pending->count()" subtitle="Revisa el comprobante y confirma en tu Nequi o Daviplata antes de abonar." icon="lucide-hourglass" tone="tone-amber">
        @if ($pending->isEmpty())
            <x-admin.empty text="No hay recargas por verificar." hint="Cuando un negocio envíe un comprobante aparecerá aquí." />
        @else
            <div class="grid gap-4 xl:grid-cols-2">
                @foreach ($pending as $recharge)
                    <div class="flex gap-4 rounded-2xl border border-white/5 bg-raised p-4">
                        @if ($recharge->voucher)
                            <a href="{{ $recharge->voucher }}" target="_blank" rel="noopener" class="group relative shrink-0" title="Ver comprobante completo">
                                <img src="{{ $recharge->voucher }}" alt="Comprobante" class="h-28 w-24 rounded-xl border border-white/10 object-cover" />
                                <span class="absolute inset-0 flex items-center justify-center rounded-xl bg-[#000000]/50 opacity-0 transition-opacity group-hover:opacity-100"><x-lucide-zoom-in class="h-5 w-5 text-[#ffffff]" /></span>
                            </a>
                        @else
                            <div class="flex h-28 w-24 shrink-0 items-center justify-center rounded-xl border border-dashed border-white/10 text-gray-500"><x-lucide-image-off class="h-6 w-6" /></div>
                        @endif
                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex items-center gap-2">
                                <span class="pill pill-warn">{{ ucfirst($recharge->payment_method) }}</span>
                                <span class="text-[11px] font-semibold text-gray-500">{{ $recharge->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="mt-1.5 text-2xl font-black text-white">{{ $money($recharge->amount) }}</p>
                            <p class="truncate text-xs font-semibold text-gray-400">{{ $recharge->user?->name }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $recharge->user?->email }}</p>
                            <div class="mt-auto flex gap-2 pt-3">
                                <form method="POST" action="{{ route('admin.recargas.update', $recharge) }}" class="flex-1">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="approved" />
                                    <button class="flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#15803d] px-3 py-2 text-xs font-bold text-[#ffffff] hover:bg-[#166534]"><x-lucide-check class="h-4 w-4" /> Llegó: abonar</button>
                                </form>
                                <form method="POST" action="{{ route('admin.recargas.update', $recharge) }}" onsubmit="return confirm('¿Rechazar esta recarga?')">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="rejected" />
                                    <button class="rounded-xl border border-red-500/30 px-3 py-2 text-xs font-bold text-loss hover:bg-red-500/10">Rechazar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.panel>

    <x-admin.panel title="Historial" :count="$recent->count()" subtitle="Últimas 30 recargas revisadas" icon="lucide-history" tone="tone-green" flush>
        @if ($recent->isEmpty())
            <div class="p-6"><x-admin.empty text="Aún no hay recargas." icon="lucide-history" /></div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-white/5 text-left text-[11px] font-black uppercase tracking-wider text-gray-500">
                            <th class="px-6 py-3">Quién</th><th class="px-4 py-3">Medio</th><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Estado</th><th class="px-6 py-3 text-right">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $recharge)
                            <tr class="admin-row border-b border-white/5 last:border-0">
                                <td class="px-6 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-admin.avatar :name="$recharge->user?->name" size="h-8 w-8 text-[11px]" />
                                        <span class="font-bold text-white">{{ $recharge->user?->name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-gray-400">{{ ucfirst($recharge->payment_method) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $recharge->created_at->format('d/m/Y h:i a') }}</td>
                                <td class="px-4 py-3"><span class="pill {{ $recharge->status === 'approved' ? 'pill-ok' : 'pill-bad' }}">{{ $recharge->status === 'approved' ? 'Abonada' : 'Rechazada' }}</span></td>
                                <td class="px-6 py-3 text-right font-black {{ $recharge->status === 'approved' ? 'text-money' : 'text-gray-500 line-through' }}">{{ $money($recharge->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.panel>
</div>
@endsection
