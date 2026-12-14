@extends('layouts.admin')

@section('title', 'Ingresos · Comercity')

@php($money = fn ($value) => '$'.number_format($value, 0, ',', '.'))
@php($grand = $walletRevenue + $sponsorRevenue + $referralRevenue)
@php($sources = collect(\App\Models\WalletTransaction::CONCEPTS)->except('recarga')->map(fn ($label, $concept) => ['label' => $label, 'total' => (int) ($byConcept[$concept]->total ?? 0), 'quantity' => (int) ($byConcept[$concept]->quantity ?? 0)])->sortByDesc('total'))
@php($maxSource = max(1, $sources->max('total')))
@php($maxContacts = max(1, $topBusinesses->max('contacts_count')))
@php($tones = ['tone-teal', 'tone-green', 'tone-amber', 'tone-coral', 'tone-violet'])

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Ingresos" subtitle="Lo que gana Comercity sin cobrar comisiones por las ventas de los negocios." icon="lucide-bar-chart-3" tone="tone-green" eyebrow="Finanzas">
        <form method="GET" class="flex rounded-2xl border border-white/10 bg-raised p-1">
            @foreach ([1 => '1 mes', 3 => '3 meses', 6 => '6 meses', 12 => '12 meses'] as $value => $label)
                <button name="meses" value="{{ $value }}" class="rounded-xl px-3.5 py-2 text-xs font-bold transition-colors {{ $months === $value ? 'bg-brand text-[#ffffff] shadow' : 'text-gray-400 hover:text-white' }}">{{ $label }}</button>
            @endforeach
        </form>
    </x-admin.page-header>

    {{-- Total del periodo --}}
    <div class="tone-green relative overflow-hidden rounded-[1.75rem] border border-white/5 bg-surface p-6 shadow-lg">
        <div class="pointer-events-none absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-brand/15 blur-3xl"></div>
        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center">
            <div class="lg:w-72">
                <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Total {{ $months === 1 ? 'del último mes' : 'de los últimos '.$months.' meses' }}</p>
                <p class="mt-1 text-4xl font-black text-money">{{ $money($grand) }}</p>
                <p class="mt-1 text-xs text-gray-500">Visibilidad + patrocinios + reservas por cobrar</p>
            </div>
            @if ($grand > 0)
                <div class="flex-1">
                    <div class="flex h-4 overflow-hidden rounded-full bg-white/5">
                        <div class="tone-teal bg-primary" style="width: {{ $walletRevenue / $grand * 100 }}%"></div>
                        <div class="tone-coral bg-primary" style="width: {{ $sponsorRevenue / $grand * 100 }}%"></div>
                        <div class="tone-violet bg-primary" style="width: {{ $referralRevenue / $grand * 100 }}%"></div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs font-semibold text-gray-400">
                        <span class="tone-teal flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary"></span> Visibilidad {{ round($walletRevenue / $grand * 100) }}%</span>
                        <span class="tone-coral flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary"></span> Patrocinios {{ round($sponsorRevenue / $grand * 100) }}%</span>
                        <span class="tone-violet flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary"></span> Reservas {{ round($referralRevenue / $grand * 100) }}%</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat label="Visibilidad (saldo)" :value="$money($walletRevenue)" hint="Destacados, pautas, sellos…" icon="lucide-sparkles" tone="tone-teal" value-class="text-money" />
        <x-admin.stat label="Patrocinios" :value="$money($sponsorRevenue)" hint="Estimado del periodo" icon="lucide-handshake" tone="tone-coral" />
        <x-admin.stat label="Reservas referidas" :value="$money($referralRevenue)" :hint="$referrals->count().' × '.$money($referralPrice).' por cobrar'" icon="lucide-ticket" tone="tone-violet" />
        <x-admin.stat label="Recargas recibidas" :value="$money($recharges)" hint="Dinero que entró como saldo" icon="lucide-wallet" tone="tone-green" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
        <x-admin.panel title="Ingresos por fuente" subtitle="Ventas de visibilidad pagadas con saldo" icon="lucide-pie-chart" tone="tone-teal">
            <div class="space-y-4">
                @foreach ($sources as $source)
                    <div class="{{ $tones[$loop->index % count($tones)] }}">
                        <div class="mb-1.5 flex items-baseline justify-between gap-3">
                            <p class="text-sm font-bold text-white">{{ $source['label'] }} <span class="text-xs font-semibold text-gray-500">· {{ $source['quantity'] }} {{ $source['quantity'] === 1 ? 'venta' : 'ventas' }}</span></p>
                            <span class="text-sm font-black {{ $source['total'] ? 'text-white' : 'text-gray-500' }}">{{ $money($source['total']) }}</span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-white/5"><div class="h-full rounded-full bg-primary" style="width: {{ $source['total'] / $maxSource * 100 }}%"></div></div>
                    </div>
                @endforeach
            </div>
        </x-admin.panel>

        <x-admin.panel title="Negocios con más contactos" subtitle="WhatsApp, llamadas y rutas en el periodo" icon="lucide-trophy" tone="tone-amber" flush>
            @forelse ($topBusinesses as $business)
                <div class="admin-row flex items-center gap-3 border-b border-white/5 px-5 py-2.5 last:border-0 sm:px-6">
                    <span class="w-6 shrink-0 text-center text-sm font-black {{ $loop->index < 3 ? 'text-primary' : 'text-gray-500' }}">{{ $loop->iteration }}</span>
                    <x-admin.avatar :name="$business->name" :src="$business->avatar" size="h-8 w-8 text-[11px]" square />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-white">{{ $business->name }}</p>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-white/5"><div class="h-full rounded-full bg-primary" style="width: {{ $business->contacts_count / $maxContacts * 100 }}%"></div></div>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-sm font-black text-white">{{ $business->contacts_count }}</p>
                        <p class="text-[10px] text-gray-500">{{ $business->views_count }} visitas</p>
                    </div>
                </div>
            @empty
                <div class="p-6"><x-admin.empty text="Sin datos todavía." icon="lucide-trophy" /></div>
            @endforelse
        </x-admin.panel>
    </div>

    <x-admin.panel title="Reservas referidas desde la guía turística" :count="$referrals->count()" subtitle="Confirma con el negocio cuáles se concretaron (el cliente da el código) y cobra la comisión acordada." icon="lucide-ticket" tone="tone-violet" flush>
        @if ($referrals->isEmpty())
            <div class="p-6"><x-admin.empty text="Aún no hay reservas referidas." icon="lucide-ticket" /></div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-white/5 text-left text-[11px] font-black uppercase tracking-wider text-gray-500"><th class="px-6 py-3">Código</th><th class="px-4 py-3">Negocio</th><th class="px-4 py-3">Fecha</th><th class="px-6 py-3 text-right">Comisión</th></tr></thead>
                    <tbody>
                        @foreach ($referrals as $referral)
                            <tr class="admin-row border-b border-white/5 last:border-0">
                                <td class="px-6 py-3"><span class="tone-violet rounded-lg bg-brand/15 px-2 py-1 font-mono text-xs font-black text-primary">{{ $referral->referral_code }}</span></td>
                                <td class="px-4 py-3 font-bold text-white">{{ $referral->business?->name }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $referral->created_at->format('d/m/Y h:i a') }}</td>
                                <td class="px-6 py-3 text-right font-black text-money">{{ $money($referralPrice) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.panel>

    @if ($sponsors->isNotEmpty())
        <x-admin.panel title="Patrocinios vigentes" :count="$sponsors->count()" icon="lucide-handshake" tone="tone-coral" flush>
            <x-slot:actions><a href="{{ route('admin.patrocinios') }}" class="text-xs font-bold text-primary hover:underline">Gestionar</a></x-slot:actions>
            @foreach ($sponsors as $sponsor)
                <div class="admin-row flex items-center gap-3 border-b border-white/5 px-5 py-3 last:border-0 sm:px-6">
                    <x-admin.avatar :name="$sponsor->name" :src="$sponsor->image" size="h-9 w-9 text-xs" square />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-white">{{ $sponsor->name }}</p>
                        <p class="truncate text-xs text-gray-500">{{ $sponsor->placementLabel() }} · hasta {{ $sponsor->ends_on->format('d/m/Y') }}</p>
                    </div>
                    <span class="shrink-0 text-sm font-black text-money">{{ $money($sponsor->monthly_amount) }}<span class="text-xs text-gray-500">/mes</span></span>
                </div>
            @endforeach
        </x-admin.panel>
    @endif
</div>
@endsection
