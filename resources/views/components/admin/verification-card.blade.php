{{-- Solicitud (registro del negocio o sello verificado) con botones de aprobar / rechazar --}}
@props(['v', 'approveLabel' => 'Aprobar', 'badgeClass' => 'pill-warn', 'cardClass' => '', 'showNotes' => true, 'action' => null, 'approveValue' => 'approved', 'badge' => 'Pendiente'])
@php($action = $action ?: route('admin.negocios.update', $v))

<div class="flex flex-col gap-5 rounded-2xl border border-white/5 bg-raised p-5 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex min-w-0 gap-4">
        <x-admin.avatar :name="$v->name" :src="$v->avatar" size="h-14 w-14 text-base" square />
        <div class="min-w-0">
            <div class="mb-1 flex flex-wrap items-center gap-2">
                <h4 class="text-base font-extrabold text-white">{{ $v->name }}</h4>
                <span class="pill {{ str_starts_with($badgeClass, 'pill') ? $badgeClass : 'pill-warn' }}">{{ $badge }}</span>
            </div>
            <div class="grid gap-x-5 gap-y-1 text-xs text-gray-400 sm:grid-cols-2">
                <p class="flex items-center gap-1.5"><x-lucide-user class="h-3.5 w-3.5 text-gray-500" /> {{ $v->owner_name ?? $v->user?->name ?? 'Propietario' }}</p>
                <p class="flex items-center gap-1.5"><x-lucide-tag class="h-3.5 w-3.5 text-gray-500" /> {{ $v->category_label ?? $v->category?->label ?? 'General' }}</p>
                <p class="flex items-center gap-1.5"><x-lucide-phone class="h-3.5 w-3.5 text-gray-500" /> {{ $v->phone ?: 'Sin número' }}</p>
                <p class="flex items-center gap-1.5"><x-lucide-map-pin class="h-3.5 w-3.5 text-gray-500" /> {{ $v->address ?: 'Sin dirección' }}</p>
                @if ($v->document_number || $v->nit)
                    <p class="flex items-center gap-1.5"><x-lucide-id-card class="h-3.5 w-3.5 text-gray-500" /> {{ $v->document_type ?? 'Cédula / NIT' }} #{{ $v->document_number ?? $v->nit }}</p>
                @endif
            </div>
            @if ($showNotes && $v->admin_notes)
                <p class="mt-2 text-xs italic text-gray-500">Nota: "{{ $v->admin_notes }}"</p>
            @endif
            @if ($v->id_front_url || $v->rut_doc_url)
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($v->id_front_url)
                        <a href="{{ $v->id_front_url }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg border border-white/10 bg-surface px-3 py-1.5 text-xs font-bold text-primary hover:border-primary/40"><x-lucide-file-text class="h-3.5 w-3.5" /> Ver cédula</a>
                    @endif
                    @if ($v->rut_doc_url)
                        <a href="{{ $v->rut_doc_url }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg border border-white/10 bg-surface px-3 py-1.5 text-xs font-bold text-primary hover:border-primary/40"><x-lucide-file-text class="h-3.5 w-3.5" /> Ver RUT</a>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="flex w-full shrink-0 gap-2 lg:w-auto">
        <form method="POST" action="{{ $action }}" class="flex-1 lg:flex-none">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="{{ $approveValue }}">
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#15803d] px-5 py-2.5 text-sm font-bold text-[#ffffff] shadow-lg shadow-[#15803d]/20 hover:bg-[#166534]">
                <x-lucide-check-circle-2 class="h-4 w-4" /> {{ $approveLabel }}
            </button>
        </form>
        <form method="POST" action="{{ $action }}" class="flex-1 lg:flex-none" onsubmit="return confirm('¿Rechazar la solicitud de {{ e($v->name) }}?')">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="rejected">
            <input type="hidden" name="notes" value="Rechazado manualmente">
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl border border-red-500/30 px-5 py-2.5 text-sm font-bold text-loss hover:bg-red-500/10">
                <x-lucide-x-circle class="h-4 w-4" /> Rechazar
            </button>
        </form>
    </div>
</div>
