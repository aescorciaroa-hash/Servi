@extends('layouts.admin')

@section('title', 'Negocios y sellos · Comercity')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Negocios y sellos" subtitle="Los negocios que se registran aparecen solos y gratis en el directorio. Aquí puedes ocultar los que tengan datos falsos y otorgar el sello verificado (pagado) tras revisar los documentos." icon="lucide-store" tone="tone-amber" eyebrow="Directorio" />

    {{-- Resumen --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat label="Publicados" :value="$totals['approved'] ?? 0" hint="Visibles en el directorio" icon="lucide-store" tone="tone-teal" value-class="text-money" />
        <x-admin.stat label="Sellos por revisar" :value="$seals->count()" hint="Ya pagados" icon="lucide-badge-check" tone="tone-amber" :alert="$seals->isNotEmpty()" href="#sellos" />
        <x-admin.stat label="Ocultos" :value="$totals['rejected'] ?? 0" hint="Quitados del directorio" icon="lucide-eye-off" tone="tone-coral" />
        <x-admin.stat label="Total guardados" :value="$totals->sum()" :hint="(($totals['pending'] ?? 0) + ($totals['on_hold'] ?? 0)).' esperando publicación'" icon="lucide-database" tone="tone-violet" />
    </div>

    @if ($withoutBusiness->isNotEmpty())
        <x-admin.panel title="Cuentas de negocio sin negocio guardado" :count="$withoutBusiness->count()" subtitle="Crearon la cuenta, pero no terminaron de registrar el negocio. Escríbeles para que entren con su correo: el sistema los lleva directo al formulario." icon="lucide-user-x" tone="tone-coral" flush>
            <div class="divide-y divide-white/5">
                @foreach ($withoutBusiness as $person)
                    <div class="admin-row flex flex-wrap items-center gap-3 px-5 py-3 sm:px-6">
                        <x-admin.avatar :name="$person->name" size="h-9 w-9 text-xs" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-white">{{ $person->name }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $person->email }} · cuenta creada {{ $person->created_at?->diffForHumans() }}</p>
                        </div>
                        @if ($person->phone)
                            <a href="https://wa.me/57{{ preg_replace('/\D/', '', $person->phone) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-[#15803d] px-3 py-1.5 text-xs font-bold text-[#ffffff]"><x-lucide-message-circle class="h-3.5 w-3.5" /> {{ $person->phone }}</a>
                        @else
                            <span class="text-xs text-gray-500">Sin teléfono</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-admin.panel>
    @endif

    @if ($verifications->isNotEmpty())
        <x-admin.panel title="Esperando publicación" :count="$verifications->count()" subtitle="Al publicarlos aparecen en el directorio." icon="lucide-hourglass" tone="tone-amber">
            <div class="space-y-3">
                @foreach ($verifications as $v)
                    <x-admin.verification-card :v="$v" approve-label="Publicar" badge="Pendiente" :show-notes="false" />
                @endforeach
            </div>
        </x-admin.panel>
    @endif

    <x-admin.panel id="sellos" title="Sellos por revisar" :count="$seals->count()" subtitle="Ya pagados. Revisa la cédula y el RUT; si rechazas, el valor vuelve al saldo del negocio." icon="lucide-badge-check" tone="tone-amber" class="scroll-mt-28">
        @if ($seals->isEmpty())
            <x-admin.empty text="No hay sellos por revisar." hint="Cuando un negocio pague el sello verificado aparecerá aquí." />
        @else
            <div class="space-y-3">
                @foreach ($seals as $v)
                    <x-admin.verification-card :v="$v" :action="route('admin.sellos.update', $v)" approve-value="granted" approve-label="Otorgar sello" badge="Sello pagado" :show-notes="false" />
                @endforeach
            </div>
        @endif
    </x-admin.panel>

    {{-- Directorio con buscador y filtros --}}
    <div x-data="{ q: '', filter: 'all', match(el) { const t = el.dataset; return (this.q === '' || t.search.includes(this.q.toLowerCase())) && (this.filter === 'all' || t[this.filter] === '1'); } }">
        <x-admin.panel title="Negocios en el directorio" :count="$approved->count()" subtitle="Los más recientes primero. «Ocultar» lo quita del directorio sin borrarlo." icon="lucide-list" tone="tone-green" flush>
            <x-slot:actions>
                <div class="relative">
                    <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />
                    <input x-model="q" type="search" placeholder="Buscar negocio, categoría…" class="admin-input !w-56 !rounded-xl !py-2 !pl-9" />
                </div>
            </x-slot:actions>

            <div class="flex flex-wrap gap-2 border-b border-white/5 px-5 py-3 sm:px-6">
                @foreach (['all' => 'Todos', 'verified' => 'Con sello', 'featured' => 'Destacados'] as $key => $label)
                    <button type="button" @click="filter = '{{ $key }}'" :class="filter === '{{ $key }}' ? 'bg-brand text-[#ffffff] border-transparent' : 'text-gray-400 border-white/10 hover:text-white'" class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-colors">{{ $label }}</button>
                @endforeach
            </div>

            @if ($approved->isEmpty())
                <div class="p-6"><x-admin.empty text="Todavía no hay negocios registrados." icon="lucide-store" /></div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-white/5 text-left text-[11px] font-black uppercase tracking-wider text-gray-500">
                                <th class="px-6 py-3">Negocio</th><th class="px-4 py-3">WhatsApp</th><th class="px-4 py-3">Registrado</th><th class="px-4 py-3">Estado</th><th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($approved as $business)
                                @php($category = $business->category_label ?? $business->category?->label)
                                <tr class="admin-row border-b border-white/5 last:border-0" x-show="match($el)"
                                    data-search="{{ mb_strtolower($business->name.' '.$category.' '.$business->phone) }}"
                                    data-verified="{{ $business->verified ? 1 : 0 }}" data-featured="{{ $business->isFeatured() ? 1 : 0 }}">
                                    <td class="px-6 py-3">
                                        <a href="{{ route('provider.show', $business) }}" target="_blank" class="group flex items-center gap-3">
                                            <x-admin.avatar :name="$business->name" :src="$business->avatar" size="h-10 w-10 text-xs" square />
                                            <div class="min-w-0">
                                                <p class="flex items-center gap-1 font-bold text-white group-hover:text-primary">{{ $business->name }} <x-lucide-external-link class="h-3 w-3 opacity-0 group-hover:opacity-100" /></p>
                                                <p class="text-xs text-gray-500">{{ $category }}</p>
                                            </div>
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-400">{{ $business->phone ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $business->created_at?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1.5">
                                            <span class="pill pill-ok">Publicado</span>
                                            @if ($business->verified)<span class="pill pill-info">Sello</span>@endif
                                            @if ($business->isFeatured())<span class="pill pill-warn" title="Hasta {{ $business->featured_until->format('d/m h:i a') }}">Destacado</span>@endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-3 text-right">
                                        <form method="POST" action="{{ route('admin.negocios.update', $business) }}" onsubmit="return confirm('¿Ocultar {{ e($business->name) }} del directorio?')">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="rejected">
                                            <input type="hidden" name="notes" value="Oculto por el administrador">
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-white/10 px-3 py-1.5 text-xs font-bold text-gray-400 hover:border-red-500/40 hover:text-loss"><x-lucide-eye-off class="h-3.5 w-3.5" /> Ocultar</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.panel>
    </div>

    @if ($hidden->isNotEmpty())
        <x-admin.panel title="Ocultos del directorio" :count="$hidden->count()" icon="lucide-eye-off" tone="tone-coral" flush>
            <div class="divide-y divide-white/5">
                @foreach ($hidden as $business)
                    <div class="admin-row flex flex-wrap items-center gap-3 px-5 py-3 sm:px-6">
                        <x-admin.avatar :name="$business->name" :src="$business->avatar" size="h-10 w-10 text-xs" square class="opacity-60" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('provider.show', $business) }}" target="_blank" class="font-bold text-white hover:text-primary">{{ $business->name }}</a>
                            <p class="text-xs text-gray-500">{{ $business->category_label ?? $business->category?->label }}{{ $business->admin_notes ? ' · '.$business->admin_notes : '' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.negocios.update', $business) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="approved">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#15803d] px-3.5 py-1.5 text-xs font-bold text-[#ffffff]"><x-lucide-eye class="h-3.5 w-3.5" /> Volver a publicar</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </x-admin.panel>
    @endif
</div>
@endsection
