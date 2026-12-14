@extends('layouts.admin')

@section('title', 'Negocios y sellos · Comercity')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Negocios y sellos" subtitle="Los negocios que se registran aparecen solos y gratis en el directorio. Aquí puedes ocultar los que tengan datos falsos. El sello verificado se paga y se otorga al revisar los documentos." />

    {{-- Resumen: cuántos negocios hay en cada estado --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach (['approved' => ['Publicados', 'text-green-600'], 'pending' => ['Esperando', 'text-amber-600'], 'rejected' => ['Ocultos', 'text-red-500'], 'total' => ['Total guardados', 'text-slate-900']] as $key => [$label, $color])
            <div class="bg-white keep-colors rounded-2xl p-4 shadow">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $label }}</p>
                <p class="text-2xl font-black {{ $color }}">{{ $key === 'total' ? $totals->sum() : ($totals[$key] ?? 0) + ($key === 'pending' ? ($totals['on_hold'] ?? 0) : 0) }}</p>
            </div>
        @endforeach
    </div>

    @if ($withoutBusiness->isNotEmpty())
        <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl overflow-x-auto">
            <h2 class="text-xl font-extrabold text-slate-900 mb-1">Cuentas de negocio sin negocio guardado ({{ $withoutBusiness->count() }})</h2>
            <p class="text-sm text-slate-500 mb-4">Crearon su cuenta como negocio, pero su negocio no quedó guardado, por eso no salen en el directorio. Escríbeles para que entren con su correo y lo registren en "Registrar mi negocio" (al entrar, el sistema los lleva directo al formulario).</p>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-slate-400 border-b border-slate-100">
                        <th class="py-2 pr-4">Nombre</th><th class="py-2 pr-4">Correo</th><th class="py-2 pr-4">Teléfono</th><th class="py-2">Cuenta creada</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($withoutBusiness as $person)
                        <tr class="border-b border-slate-50">
                            <td class="py-2.5 pr-4 font-bold text-slate-800">{{ $person->name }}</td>
                            <td class="py-2.5 pr-4 text-slate-500">{{ $person->email }}</td>
                            <td class="py-2.5 pr-4 text-slate-500 whitespace-nowrap">{{ $person->phone ?: '—' }}</td>
                            <td class="py-2.5 text-slate-500 whitespace-nowrap">{{ $person->created_at?->format('d/m/Y h:i a') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($verifications->isNotEmpty())
        <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
            <h2 class="text-xl font-extrabold text-slate-900 mb-1">Esperando publicación ({{ $verifications->count() }})</h2>
            <p class="text-sm text-slate-500 mb-6">Al publicarlos aparecen en el directorio.</p>
            <div class="space-y-4">
                @foreach ($verifications as $v)
                    <x-admin.verification-card :v="$v" approve-label="Publicar" badge-class="bg-yellow-100 text-yellow-700" card-class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-slate-200" :show-notes="false" />
                @endforeach
            </div>
        </div>
    @endif

    <div id="sellos" class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl scroll-mt-28">
        <h2 class="text-xl font-extrabold text-slate-900 mb-1">Sellos por revisar ({{ $seals->count() }})</h2>
        <p class="text-sm text-slate-500 mb-6">Ya pagados. Revisa la cédula y el RUT; si rechazas, el valor vuelve al saldo del negocio.</p>
        @if ($seals->isEmpty())
            <div class="text-center py-12 bg-slate-50 rounded-3xl border border-slate-100">
                <x-lucide-check-circle-2 class="w-12 h-12 text-green-500 mx-auto mb-3" />
                <p class="text-slate-500 font-bold">No hay sellos por revisar.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($seals as $v)
                    <x-admin.verification-card :v="$v" :action="route('admin.sellos.update', $v)" approve-value="granted" approve-label="Otorgar sello" badge="Sello pagado" badge-class="bg-amber-100 text-amber-700" card-class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-slate-200" :show-notes="false" />
                @endforeach
            </div>
        @endif
    </div>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl overflow-x-auto">
        <h2 class="text-xl font-extrabold text-slate-900 mb-1">Negocios en el directorio ({{ $approved->count() }})</h2>
        <p class="text-sm text-slate-500 mb-4">Los más recientes primero. "Ocultar" lo quita del directorio sin borrarlo.</p>
        @if ($approved->isEmpty())
            <p class="text-center py-10 bg-slate-50 rounded-3xl border border-slate-100 text-slate-500 font-bold">Todavía no hay negocios registrados.</p>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-slate-400 border-b border-slate-100">
                        <th class="py-2 pr-4">Negocio</th><th class="py-2 pr-4">Categoría</th><th class="py-2 pr-4">WhatsApp</th><th class="py-2 pr-4">Registrado</th><th class="py-2 pr-4">Sello</th><th class="py-2 pr-4">Destacado</th><th class="py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($approved as $business)
                        <tr class="border-b border-slate-50">
                            <td class="py-2.5 pr-4 font-bold text-slate-800"><a href="{{ route('provider.show', $business) }}" target="_blank" class="hover:text-primary">{{ $business->name }}</a></td>
                            <td class="py-2.5 pr-4 text-slate-500">{{ $business->category_label ?? $business->category?->label }}</td>
                            <td class="py-2.5 pr-4 text-slate-500 whitespace-nowrap">{{ $business->phone ?: '—' }}</td>
                            <td class="py-2.5 pr-4 text-slate-500 whitespace-nowrap">{{ $business->created_at?->format('d/m/Y') }}</td>
                            <td class="py-2.5 pr-4">{!! $business->verified ? '<span class="text-green-600 font-bold">Verificado</span>' : '<span class="text-slate-400">—</span>' !!}</td>
                            <td class="py-2.5 pr-4">{!! $business->isFeatured() ? '<span class="text-primary font-bold">Hasta '.e($business->featured_until->format('d/m h:i a')).'</span>' : '<span class="text-slate-400">—</span>' !!}</td>
                            <td class="py-2.5 text-right">
                                <form method="POST" action="{{ route('admin.negocios.update', $business) }}" onsubmit="return confirm('¿Ocultar {{ e($business->name) }} del directorio?')">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="rejected">
                                    <input type="hidden" name="notes" value="Oculto por el administrador">
                                    <button type="submit" class="px-3 py-1.5 rounded-full border border-red-300 text-red-500 hover:bg-red-50 text-xs font-bold">Ocultar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($hidden->isNotEmpty())
        <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl overflow-x-auto">
            <h2 class="text-xl font-extrabold text-slate-900 mb-4">Ocultos del directorio ({{ $hidden->count() }})</h2>
            <table class="w-full text-sm">
                <tbody>
                    @foreach ($hidden as $business)
                        <tr class="border-b border-slate-50">
                            <td class="py-2.5 pr-4 font-bold text-slate-800"><a href="{{ route('provider.show', $business) }}" target="_blank" class="hover:text-primary">{{ $business->name }}</a></td>
                            <td class="py-2.5 pr-4 text-slate-500">{{ $business->category_label ?? $business->category?->label }}</td>
                            <td class="py-2.5 pr-4 text-slate-500">{{ $business->admin_notes }}</td>
                            <td class="py-2.5 text-right">
                                <form method="POST" action="{{ route('admin.negocios.update', $business) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="px-3 py-1.5 rounded-full bg-[#00a859] text-[#ffffff] text-xs font-bold">Volver a publicar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
