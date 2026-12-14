@extends('layouts.admin')

@section('title', 'Panel de Administración · Comercity')

@php($money = fn ($value) => '$'.number_format($value, 0, ',', '.'))

@section('content')
<div class="space-y-6 pb-12 font-sans">
    <x-admin.page-header title="Hola, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }} 👋" subtitle="Así va Comercity este mes: ingresos sin comisiones por visibilidad, patrocinios y reservas referidas." icon="lucide-layout-dashboard" tone="tone-teal" eyebrow="Resumen de {{ now()->translatedFormat('F Y') }}">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.patrocinios') }}" class="tone-coral inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-xs font-bold text-[#ffffff] shadow-lg shadow-brand/25"><x-lucide-plus class="h-4 w-4" /> Patrocinio</a>
            <a href="{{ route('admin.eventos') }}" class="tone-violet inline-flex items-center gap-2 rounded-xl border border-white/10 bg-raised px-4 py-2.5 text-xs font-bold text-white hover:border-primary/40"><x-lucide-calendar-plus class="h-4 w-4 text-primary" /> Evento</a>
        </div>
    </x-admin.page-header>

    {{-- Lo que requiere atención --}}
    @if ($seals->isNotEmpty() || $pendingRecharges->isNotEmpty())
        <div class="tone-amber flex flex-col gap-3 rounded-2xl border border-primary/30 bg-brand/10 px-5 py-4 sm:flex-row sm:items-center">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand text-[#ffffff]"><x-lucide-bell-ring class="h-5 w-5" /></span>
            <p class="flex-1 text-sm font-bold text-white">
                Tienes pendientes:
                @if ($pendingRecharges->isNotEmpty()) {{ $pendingRecharges->count() }} {{ $pendingRecharges->count() === 1 ? 'recarga' : 'recargas' }} por {{ $money($pendingRecharges->sum('amount')) }}@endif
                @if ($seals->isNotEmpty() && $pendingRecharges->isNotEmpty()) y @endif
                @if ($seals->isNotEmpty()) {{ $seals->count() }} {{ $seals->count() === 1 ? 'sello' : 'sellos' }} por revisar @endif
            </p>
            <div class="flex gap-2">
                @if ($pendingRecharges->isNotEmpty())<a href="{{ route('admin.recargas') }}" class="rounded-xl bg-brand px-4 py-2 text-xs font-bold text-[#ffffff]">Ver recargas</a>@endif
                @if ($seals->isNotEmpty())<a href="{{ route('admin.negocios') }}#sellos" class="rounded-xl border border-primary/40 px-4 py-2 text-xs font-bold text-primary">Ver sellos</a>@endif
            </div>
        </div>
    @endif

    {{-- Cifras del mes --}}
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-admin.stat label="Ventas de visibilidad" :value="$money($monthRevenue)" hint="Destacados, pautas, sellos y empleos" icon="lucide-trending-up" tone="tone-teal" value-class="text-money" :href="route('admin.reportes')" />
        <x-admin.stat label="Patrocinios vigentes" :value="$money($monthSponsors)" hint="Valor mensual de contratos" icon="lucide-handshake" tone="tone-coral" :href="route('admin.patrocinios')" />
        <x-admin.stat label="Contactos generados" :value="number_format($monthContacts, 0, ',', '.')" hint="WhatsApp, llamadas y rutas" icon="lucide-message-circle" tone="tone-green" />
        <x-admin.stat label="Reservas referidas" :value="$monthReferrals" hint="Desde la guía turística" icon="lucide-ticket" tone="tone-violet" :href="route('admin.reportes')" />
    </div>

    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-admin.stat label="Negocios publicados" :value="$publishedCount" :hint="'+'.$newThisWeek.' esta semana'" icon="lucide-store" tone="tone-amber" :href="route('admin.negocios')" />
        <x-admin.stat label="Sellos por revisar" :value="$seals->count()" hint="Ya pagados" icon="lucide-badge-check" tone="tone-amber" :alert="$seals->isNotEmpty()" :href="route('admin.negocios').'#sellos'" />
        <x-admin.stat label="Recargas por verificar" :value="$pendingRecharges->count()" :hint="$money($pendingRecharges->sum('amount'))" icon="lucide-wallet" tone="tone-teal" :alert="$pendingRecharges->isNotEmpty()" :href="route('admin.recargas')" />
        <x-admin.stat label="Usuarios" :value="number_format($usersCount, 0, ',', '.')" :hint="'+'.$newUsersWeek.' esta semana'" icon="lucide-users" tone="tone-violet" :href="route('admin.usuarios')" />
    </div>

    {{-- Gráficas --}}
    <div class="grid gap-6 lg:grid-cols-5">
        <x-admin.panel title="Contactos de los últimos 14 días" subtitle="Clientes que tocaron WhatsApp, Llamar o Cómo llegar" icon="lucide-activity" tone="tone-green" class="lg:col-span-3">
            <x-admin.bars :data="$daily" />
        </x-admin.panel>
        <x-admin.panel title="Ingresos por mes" subtitle="Ventas de visibilidad con saldo" icon="lucide-bar-chart-3" tone="tone-teal" class="lg:col-span-2">
            <x-admin.bars :data="$monthly" money />
        </x-admin.panel>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Últimas ventas --}}
        <x-admin.panel title="Últimos ingresos" icon="lucide-receipt" tone="tone-teal" class="lg:col-span-3" flush>
            <x-slot:actions><a href="{{ route('admin.reportes') }}" class="text-xs font-bold text-primary hover:underline">Ver todo</a></x-slot:actions>
            @forelse ($latestCharges as $charge)
                <div class="admin-row flex items-center gap-3 border-b border-white/5 px-5 py-3 last:border-0 sm:px-6">
                    <x-admin.avatar :name="$charge->user?->name" size="h-9 w-9 text-xs" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-white">{{ $charge->description }}</p>
                        <p class="truncate text-xs text-gray-500">{{ $charge->user?->name }} · {{ $charge->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="pill pill-info no-dot hidden sm:inline-flex">{{ $charge->conceptLabel() }}</span>
                    <span class="shrink-0 text-sm font-black text-money">+{{ $money($charge->amount) }}</span>
                </div>
            @empty
                <div class="p-6"><x-admin.empty text="Aún no hay ventas de visibilidad." icon="lucide-receipt" /></div>
            @endforelse
        </x-admin.panel>

        {{-- Próximos eventos --}}
        <x-admin.panel title="Próximos eventos" icon="lucide-calendar" tone="tone-violet" class="lg:col-span-2">
            <x-slot:actions><a href="{{ route('admin.eventos') }}" class="text-xs font-bold text-primary hover:underline">Gestionar</a></x-slot:actions>
            <div class="space-y-3">
                @forelse ($upcomingEvents as $event)
                    <div class="flex items-center gap-3 rounded-2xl border border-white/5 bg-raised p-3">
                        <div class="w-12 shrink-0 rounded-xl bg-brand py-1.5 text-center text-[#ffffff]">
                            <span class="block text-lg font-black leading-none">{{ $event->starts_at->format('d') }}</span>
                            <span class="block text-[10px] font-bold uppercase">{{ $event->starts_at->translatedFormat('M') }}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-white">{{ $event->title }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $event->starts_at->format('h:i a') }}{{ $event->place ? ' · '.$event->place : '' }}</p>
                        </div>
                    </div>
                @empty
                    <x-admin.empty text="No hay eventos próximos." icon="lucide-calendar" />
                @endforelse
            </div>
        </x-admin.panel>
    </div>
</div>
@endsection
